# Laravel Moderation

A simple content moderation system for Laravel: approve, reject or postpone resources like posts, comments
or users. Moderated models are hidden from normal queries until they are approved.

## Requirements

- PHP 8.2+
- Laravel 12 or 13

## Installation

```bash
composer require stepanenko3/laravel-moderation
```

Optionally publish the config (the defaults work without it):

```bash
php artisan vendor:publish --tag=moderation-config
```

Add the columns to the table and the trait to the model:

```php
Schema::table('posts', function (Blueprint $table) {
    $table->unsignedTinyInteger('status')->default(0); // Status::PENDING
    $table->timestamp('moderated_at')->nullable();
    // $table->foreignId('moderated_by')->nullable(); // with 'moderated_by_column' => 'moderated_by'
});
```

```php
use Stepanenko3\Moderation\Moderatable;

class Post extends Model
{
    use Moderatable;
}
```

## Usage

```php
use Stepanenko3\Moderation\Status;

Post::approve($id);   // returns the post; ModelNotFoundException for an unknown id
Post::reject($id);
Post::postpone($id);

$post->markApproved(); // also markRejected(), markPostponed(), markPending()
$post->isApproved();   // also isRejected(), isPostponed(), isPending()

Post::query()->where('user_id', $userId)->approve(); // a query update, returns the number of rows

Post::all();              // approved only (strict mode; otherwise everything except rejected)
Post::pending()->get();   // also rejected(), postponed()
Post::withPending()->get(); // approved and pending; also withRejected(), withPostponed()
Post::withAnyStatus()->get();
```

With `moderated_by_column` set, the id of the signed-in user is saved (`null` in queue jobs and console
commands). A model can change the columns and the mode:

```php
class Post extends Model
{
    use Moderatable;

    const MODERATION_STATUS = 'moderation_status';
    const MODERATED_AT = 'moderation_date';
    const MODERATED_BY = 'moderated_by';

    public static $strictModeration = false;
}
```

## Testing

```bash
composer test
```

## License

MIT (see `composer.json`).
