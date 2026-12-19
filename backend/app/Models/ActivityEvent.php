<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ActivityEvent extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'activity_events';

    protected $guarded = [];

    public $timestamps = true;
}
