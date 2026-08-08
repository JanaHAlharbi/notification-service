<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceSystem extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'api_key_hash', 'active'];

    protected $hidden = ['api_key_hash'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function notificationEvents(): HasMany
    {
        return $this->hasMany(NotificationEvent::class);
    }

    /**
     * Hash a plaintext API key the same way every time, so we can look up
     * a source system purely by comparing hashes (we never store or log
     * plaintext keys).
     */
    public static function hashKey(string $plaintextKey): string
    {
        return hash('sha256', $plaintextKey);
    }
}
