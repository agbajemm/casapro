<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** occupancy_summary (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class OccupancySummaryTool extends ManagerTool
{
    public function name(): string
    {
        return 'occupancy_summary';
    }

    public function description(): string
    {
        return 'Occupancy summary: units, occupied, vacant.';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->occupancySummary($estateId, $input),
            summary: 'occupancy_summary read',
        );
    }
}
