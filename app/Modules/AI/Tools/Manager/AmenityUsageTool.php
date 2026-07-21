<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** amenity_usage (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class AmenityUsageTool extends ManagerTool
{
    public function name(): string
    {
        return 'amenity_usage';
    }

    public function description(): string
    {
        return 'Amenity usage breakdown.';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->amenityUsage($estateId, $input),
            summary: 'amenity_usage read',
        );
    }
}
