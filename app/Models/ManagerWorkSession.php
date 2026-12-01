<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManagerWorkSession extends Model
{
    protected $fillable = [
        'application_id',
        'user_id',
        'seconds',
        'started_at',
        'paused_at',
        'last_ping_at',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'paused_at'    => 'datetime',
        'last_ping_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->paused_at === null && $this->started_at !== null;
    }

    /**
     * Total active seconds (accumulated + current segment).
     */
    public function getTotalSecondsAttribute(): int
    {
        $total = (int) $this->seconds;

        if ($this->isActive() && $this->started_at) {
            $total += max(0, now()->timestamp - $this->started_at->timestamp);
        }

        return $total;
    }
}
