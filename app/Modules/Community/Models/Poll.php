<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Poll / AGM vote (community.md). mode one_per_unit|one_per_person; anonymous
 * ballots carry no voter reference. Certification freezes results_snapshot.
 */
class Poll extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'created_by', 'question', 'mode', 'anonymous', 'status',
        'closes_at', 'certified_by', 'certified_at', 'results_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'anonymous' => 'boolean',
            'closes_at' => 'datetime',
            'certified_at' => 'datetime',
            'results_snapshot' => 'array',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function isCertified(): bool
    {
        return $this->status === 'certified';
    }
}
