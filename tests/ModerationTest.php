<?php

namespace Stepanenko3\Moderation\Tests;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\Moderation\Status;
use Stepanenko3\Moderation\Tests\Fixtures\Post;

class ModerationTest extends TestCase
{
    #[Test]
    public function it_works_without_publishing_the_config(): void
    {
        $this->assertSame('status', (new Post())->getStatusColumn());
        $this->assertSame('posts.status', (new Post())->getQualifiedStatusColumn());
        $this->assertSame('moderated_at', (new Post())->getModeratedAtColumn());
    }

    #[Test]
    public function strict_mode_shows_only_approved_posts(): void
    {
        $this->posts();

        $this->assertSame(['Approved'], $this->titles(Post::query()));
        $this->assertSame(2, Post::withPending()->count());
    }

    #[Test]
    public function non_strict_mode_hides_only_rejected_posts(): void
    {
        config(['moderation.strict' => false]);
        $this->posts();

        $this->assertSame(['Pending', 'Approved', 'Postponed'], $this->titles(Post::query()));
    }

    #[Test]
    public function query_helpers_filter_by_status(): void
    {
        $this->posts();

        $this->assertSame(['Pending'], $this->titles(Post::pending()));
        $this->assertSame(['Rejected'], $this->titles(Post::rejected()));
        $this->assertSame(['Postponed'], $this->titles(Post::postponed()));
        $this->assertSame(['Pending', 'Approved'], $this->titles(Post::withPending()));
        $this->assertSame(['Approved', 'Rejected'], $this->titles(Post::withRejected()));
        $this->assertSame(['Approved', 'Postponed'], $this->titles(Post::withPostponed()));
        $this->assertSame(['Pending', 'Approved', 'Rejected', 'Postponed'], $this->titles(Post::withAnyStatus()));
        // The same on a query that has other constraints.
        $this->assertSame(['Pending'], $this->titles(Post::query()->where('title', 'like', 'P%')->pending()));
        $this->assertSame(['Approved'], $this->titles(Post::query()->where('title', '!=', 'Pending')->withPending()));
    }

    #[Test]
    public function approve_and_reject_by_id(): void
    {
        Carbon::setTestNow('2026-12-22 10:00:00');
        $posts = $this->posts();

        $approved = Post::approve($posts['pending']->id);
        $this->assertTrue($approved->isApproved());
        $this->assertTrue($approved->moderated_at->equalTo(now()));

        $this->assertTrue(Post::reject($posts['approved']->id)->isRejected());
        $this->assertTrue(Post::postpone($posts['rejected']->id)->isPostponed());
        $this->assertSame(['Pending'], $this->titles(Post::query()));
    }

    #[Test]
    public function an_unknown_id_throws_model_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        Post::approve(999);
    }

    #[Test]
    public function mark_methods_update_the_instance(): void
    {
        $post = Post::create(['title' => 'Draft', 'status' => Status::PENDING]);

        $post->markApproved();
        $this->assertTrue($post->isApproved());
        $this->assertInstanceOf(Carbon::class, $post->moderated_at);
        // The instance matches the database: nothing to save.
        $this->assertFalse($post->isDirty());
        $this->assertSame(Status::APPROVED, (int) Post::withAnyStatus()->find($post->id)->status);

        $post->markRejected();
        $this->assertTrue($post->isRejected());
        $post->markPostponed();
        $this->assertTrue($post->isPostponed());
        $post->markPending();
        $this->assertTrue($post->isPending());
        $this->assertSame(Status::PENDING, (int) Post::withAnyStatus()->find($post->id)->status);
    }

    #[Test]
    public function the_moderator_is_saved_when_enabled(): void
    {
        config(['moderation.moderated_by_column' => 'moderated_by']);
        $user = User::forceCreate(['name' => 'Mod', 'email' => 'mod@example.test', 'password' => 'x']);
        $posts = $this->posts();

        $this->actingAs($user);
        $this->assertSame($user->id, (int) Post::approve($posts['pending']->id)->moderated_by);

        // A query update sets it too.
        Post::query()->where('title', 'Rejected')->approve();
        $this->assertSame($user->id, (int) Post::withAnyStatus()->where('title', 'Rejected')->value('moderated_by'));
    }

    #[Test]
    public function without_a_user_the_moderator_is_null(): void
    {
        config(['moderation.moderated_by_column' => 'moderated_by']);
        $posts = $this->posts();

        // From a queue job or a console command there is no user.
        $this->assertNull(Post::approve($posts['pending']->id)->moderated_by);
        $this->assertSame(1, Post::query()->where('title', 'Rejected')->approve());
    }

    #[Test]
    public function a_model_can_override_the_columns_and_strictness(): void
    {
        $this->posts();

        $post = new class () extends Post {
            public const MODERATION_STATUS = 'status';

            public static $strictModeration = false;

            protected $table = 'posts';
        };

        $this->assertSame(['Pending', 'Approved', 'Postponed'], $this->titles($post::query()));
    }

    private function posts(): array
    {
        return [
            'pending' => Post::create(['title' => 'Pending', 'status' => Status::PENDING]),
            'approved' => Post::create(['title' => 'Approved', 'status' => Status::APPROVED]),
            'rejected' => Post::create(['title' => 'Rejected', 'status' => Status::REJECTED]),
            'postponed' => Post::create(['title' => 'Postponed', 'status' => Status::POSTPONED]),
        ];
    }

    private function titles($query): array
    {
        return $query->orderBy('id')->pluck('title')->all();
    }
}
