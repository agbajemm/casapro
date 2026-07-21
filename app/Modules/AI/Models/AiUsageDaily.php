<?php

namespace App\Modules\AI\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Daily token metering per surface and model (PLAYBOOK 7B). Includes cache
 * read/write and batch share columns for the HQ cache-hit and batch-share reads.
 */
class AiUsageDaily extends Model
{
    use BelongsToEstate;

    protected $table = 'ai_usage_daily';

    protected $fillable = [
        'estate_id', 'usage_date', 'surface', 'model',
        'input_tokens', 'output_tokens', 'cache_read_tokens',
        'cache_write_tokens', 'batch_tokens', 'request_count',
    ];

    protected function casts(): array
    {
        // usage_date is kept as a plain Y-m-d string so firstOrNew matches on the
        // exact stored value (a date cast serialises to a datetime and misses).
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cache_read_tokens' => 'integer',
            'cache_write_tokens' => 'integer',
            'batch_tokens' => 'integer',
            'request_count' => 'integer',
        ];
    }
}
