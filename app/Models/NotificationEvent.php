<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_system_id', 'event_id', 'event_type',
        'recipients', 'channels', 'payload', 'status',
    ];

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'channels' => 'array',
            'payload' => 'array',
        ];
    }

    public function sourceSystem(): BelongsTo
    {
        return $this->belongsTo(SourceSystem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}
