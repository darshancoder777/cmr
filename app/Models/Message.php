<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Message extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'messages';
    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime', 'raw' => 'array'];
}
