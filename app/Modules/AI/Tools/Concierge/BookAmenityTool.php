<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\AmenityService;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/** book_amenity (PLAYBOOK 7 feature 1). Mutating; books for the caller only. */
class BookAmenityTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private AmenityService $amenities,
    ) {}

    public function name(): string
    {
        return 'book_amenity';
    }

    public function description(): string
    {
        return 'Book an amenity slot for the current resident.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'amenity' => ['type' => 'string'],
                'date' => ['type' => 'string'],
                'slot' => ['type' => 'string'],
            ],
            'required' => ['amenity', 'date', 'slot'],
        ];
    }

    public function rules(): array
    {
        return [
            'amenity' => ['required', 'string', 'max:80'],
            'date' => ['required', 'string', 'max:40'],
            'slot' => ['required', 'string', 'max:40'],
        ];
    }

    public function isMutating(): bool
    {
        return true;
    }

    public function authorize(User $user, int $estateId): bool
    {
        return $this->occupancy->primaryUnitId($user, $estateId) !== null;
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        // Booking is bound to the caller server-side; the model cannot book for another resident.
        $result = $this->amenities->bookForCaller($user, $estateId, [
            'amenity' => $input['amenity'],
            'date' => $input['date'],
            'slot' => $input['slot'],
        ]);

        return ToolResult::ok(
            data: ['amenity' => $result['amenity'], 'date' => $result['date'], 'slot' => $result['slot'], 'status' => $result['status']],
            summary: 'Amenity '.$result['amenity'].' booked',
            deepLink: $result['deep_link'] ?? null,
        );
    }
}
