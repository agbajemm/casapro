<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\Announcements;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/** get_announcements (PLAYBOOK 7 feature 1). Read-only. */
class GetAnnouncementsTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private Announcements $announcements,
    ) {}

    public function name(): string
    {
        return 'get_announcements';
    }

    public function description(): string
    {
        return 'Get recent estate announcements.';
    }

    public function schema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function rules(): array
    {
        return [];
    }

    public function authorize(User $user, int $estateId): bool
    {
        return $this->occupancy->primaryUnitId($user, $estateId) !== null;
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        $items = $this->announcements->recentForEstate($estateId, 5);

        return ToolResult::ok(data: ['announcements' => $items], summary: 'Announcements read');
    }
}
