<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Modules\Identity\Models\Building;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] M14 channel. estate/building channels are "official" (gold marker,
 * SYNTHESIS 2.4); groups are resident/manager created.
 */
class Channel extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'type', 'name', 'building_id', 'settings',
        'created_by', 'status', 'slow_mode_seconds',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'slow_mode_seconds' => 'integer',
        ];
    }

    public function isOfficial(): bool
    {
        return in_array($this->type, ['estate', 'building'], true);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ChannelMember::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberFor(int $userId): ?ChannelMember
    {
        return $this->members()->where('user_id', $userId)->first();
    }
}
