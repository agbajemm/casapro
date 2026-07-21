<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** ticket_stats (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class TicketStatsTool extends ManagerTool
{
    public function name(): string
    {
        return 'ticket_stats';
    }

    public function description(): string
    {
        return 'Ticket statistics: open, closed, by category.';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->ticketStats($estateId, $input),
            summary: 'ticket_stats read',
        );
    }
}
