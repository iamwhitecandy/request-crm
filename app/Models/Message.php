<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'user_id',
        'body',
        'photo_path',
        'read_by_user',
        'read_by_manager',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
