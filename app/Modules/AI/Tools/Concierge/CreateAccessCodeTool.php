<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\AccessCodeMinting;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/**
 * create_access_code (PLAYBOOK 7 feature 1). Mutating: re-runs the object-scope
 * check (SEC-P2-14) so a model-named unit cannot widen scope. Mints only for the
 * caller's own occupied unit, exactly as the REST controller would.
 */
class CreateAccessCodeTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private AccessCodeMinting $minting,
    ) {}

    public function name(): string
    {
        return 'create_access_code';
    }

    public function description(): string
    {
        return 'Create a visitor access code for the current resident\'s own unit.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'purpose' => ['type' => 'string', 'description' => 'e.g. visitor, delivery, artisan'],
                'valid_from' => ['type' => 'string', 'description' => 'ISO datetime the code becomes valid'],
                'valid_to' => ['type' => 'string', 'description' => 'ISO datetime the code expires'],
                'visitor_name' => ['type' => 'string'],
                'unit_id' => ['type' => 'integer', 'description' => 'Optional; must be the caller\'s own unit'],
            ],
            'required' => ['purpose', 'valid_from', 'valid_to'],
        ];
    }

    public function rules(): array
    {
        return [
            'purpose' => ['required', 'string', 'max:60'],
            'valid_from' => ['required', 'string', 'max:40'],
            'valid_to' => ['required', 'string', 'max:40'],
            'visitor_name' => ['nullable', 'string', 'max:120'],
            'unit_id' => ['nullable', 'integer'],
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
        // Object-scope re-check: resolve the caller's own unit; refuse a foreign one.
        $unitId = $input['unit_id'] ?? $this->occupancy->primaryUnitId($user, $estateId);

        if ($unitId === null || ! $this->occupancy->occupiesUnit($user, $estateId, (int) $unitId)) {
            return ToolResult::fail('You can only create an access code for your own occupied unit.');
        }

        $result = $this->minting->mintForCaller($user, $estateId, [
            'unit_id' => (int) $unitId,
            'purpose' => $input['purpose'],
            'valid_from' => $input['valid_from'],
            'valid_to' => $input['valid_to'],
            'visitor_name' => $input['visitor_name'] ?? null,
        ]);

        return ToolResult::ok(
            data: [
                'code' => $result['code'],
                'valid_from' => $result['valid_from'],
                'valid_to' => $result['valid_to'],
            ],
            summary: 'Access code minted for unit '.$unitId,
            deepLink: $result['deep_link'] ?? null,
        );
    }
}
