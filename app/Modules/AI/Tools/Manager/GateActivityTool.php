<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** gate_activity (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class GateActivityTool extends ManagerTool
{
    public function name(): string
    {
        return 'gate_activity';
    }

    public function description(): string
    {
        return 'Gate entry activity and oddities.';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->gateActivity($estateId, $input),
            summary: 'gate_activity read',
        );
    }
}
