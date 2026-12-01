<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $casts = [
        'sheet_exported_at' => 'datetime',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'full_name',
        'client_code',
        'phone',
        'telegram',
        'subject',
        'photo_path',
        'status',
        'source_channel',
        'department',
        'external_ref',
        'service_tier',
        'region',
        'budget_limit',
        'processed_date',
        'contact_email',
        'secondary_email',
        'batch_code',
        'account_number',
        'external_url',
        'stage',
        'manager',
        'stage_date',
        'processed_time',
        'company_name',
        'additional_info',
        'payment_status',
        'price',
        'currency',
        'first_manager',
        'first_time',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function sheetExportedBy()
    {
        return $this->belongsTo(User::class, 'sheet_exported_by');
    }

    public function workSessions()
    {
        return $this->hasMany(ManagerWorkSession::class);
    }

    public function getColorClassAttribute(): string
    {
        return match ($this->status) {
            'Одобрено' => 'bg-green-100 text-green-800 border-green-400',
            'Отклонено' => 'bg-red-100 text-red-800 border-red-400',
            'Особый' => 'bg-purple-100 text-purple-800 border-purple-400',
            default => 'bg-yellow-100 text-yellow-800 border-yellow-400',
        };
    }
}
