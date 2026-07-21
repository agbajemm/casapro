<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Incident log entry; may link to an SOS alert. */
class Incident extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'reported_by', 'category', 'title', 'description', 'severity',
        'occurred_at', 'location', 'photos', 'sos_alert_id', 'status', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'photos' => 'array',
            'meta' => 'array',
        ];
    }

    public function sosAlert()
    {
        return $this->belongsTo(SosAlert::class, 'sos_alert_id');
    }
}
