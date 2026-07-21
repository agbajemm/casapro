<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/** query_arrears (PLAYBOOK 7 feature 8). Read-only manager copilot tool. */
class QueryArrearsTool extends ManagerTool
{
    public function name(): string
    {
        return 'query_arrears';
    }

    public function description(): string
    {
        return 'Query estate arrears (aging, amounts).';
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        return ToolResult::ok(
            data: $this->data->arrears($estateId, $input),
            summary: 'query_arrears read',
        );
    }
}
