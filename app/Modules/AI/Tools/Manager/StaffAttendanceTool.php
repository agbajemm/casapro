<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** staff_attendance (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class StaffAttendanceTool extends ManagerTool
{
    public function name(): string
    {
        return 'staff_attendance';
    }

    public function description(): string
    {
        return 'Staff attendance roster.';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->staffAttendance($estateId, $input),
            summary: 'staff_attendance read',
        );
    }
}
