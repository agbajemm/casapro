<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] A comment on a ticket. Photos reference upload tokens. */
class TicketComment extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'ticket_id', 'author_id', 'body', 'photos'];

    protected function casts(): array
    {
        return ['photos' => 'array'];
    }
}
