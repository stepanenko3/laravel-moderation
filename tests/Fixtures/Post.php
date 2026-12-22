<?php

namespace Stepanenko3\Moderation\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Stepanenko3\Moderation\Moderatable;

class Post extends Model
{
    use Moderatable;

    protected $guarded = [];
}
