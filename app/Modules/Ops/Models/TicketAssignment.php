<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Ticket assignment record (staff member or external vendor). */
class TicketAssignment extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'ticket_id', 'staff_id', 'vendor_id', 'assigned_by', 'note'];
}
