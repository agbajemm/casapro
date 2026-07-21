<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\AmenityService;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/** get_amenity_availability (PLAYBOOK 7 feature 1). Read-only. */
class GetAmenityAvailabilityTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private AmenityService $amenities,
    ) {}

    public function name(): string
    {
        return 'get_amenity_availability';
    }

    public function description(): string
    {
        return 'Check available amenity slots for the estate.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'amenity' => ['type' => 'string'],
                'date' => ['type' => 'string'],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'amenity' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function authorize(User $user, int $estateId): bool
    {
        return $this->occupancy->primaryUnitId($user, $estateId) !== null;
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        $slots = $this->amenities->availability($user, $estateId, [
            'amenity' => $input['amenity'] ?? null,
            'date' => $input['date'] ?? null,
        ]);

        return ToolResult::ok(data: ['availability' => $slots], summary: 'Availability read');
    }
}
