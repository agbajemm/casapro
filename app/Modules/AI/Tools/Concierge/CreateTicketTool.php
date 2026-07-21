<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Contracts\TicketCreation;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/** create_ticket (PLAYBOOK 7 feature 1). Mutating; scoped to the caller's unit. */
class CreateTicketTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private TicketCreation $tickets,
    ) {}

    public function name(): string
    {
        return 'create_ticket';
    }

    public function description(): string
    {
        return 'Open a maintenance ticket for the current resident.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'category' => ['type' => 'string'],
                'unit_id' => ['type' => 'integer', 'description' => 'Optional; must be the caller\'s own unit'],
            ],
            'required' => ['title', 'description'],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:140'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:60'],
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
        $unitId = $input['unit_id'] ?? $this->occupancy->primaryUnitId($user, $estateId);

        if ($unitId !== null && ! $this->occupancy->occupiesUnit($user, $estateId, (int) $unitId)) {
            return ToolResult::fail('You can only open a ticket for your own occupied unit.');
        }

        $result = $this->tickets->createForCaller($user, $estateId, [
            'title' => $input['title'],
            'description' => $input['description'],
            'category' => $input['category'] ?? null,
            'unit_id' => $unitId ? (int) $unitId : null,
        ]);

        return ToolResult::ok(
            data: ['reference' => $result['reference'], 'status' => $result['status']],
            summary: 'Ticket '.$result['reference'].' created',
            deepLink: $result['deep_link'] ?? null,
        );
    }
}
