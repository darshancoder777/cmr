<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Conversation extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'conversations';
    protected $guarded = [];
    protected $casts = ['tags' => 'array', 'last_message_at' => 'datetime'];
}
