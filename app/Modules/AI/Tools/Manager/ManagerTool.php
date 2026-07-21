<?php

namespace App\Modules\AI\Tools\Manager;

use App\Models\User;
use App\Modules\AI\Contracts\ManagerData;
use App\Modules\AI\Tools\Tool;

/**
 * Base for the read-only Manager Copilot tools (PLAYBOOK 7 feature 8). Every one
 * requires an estate management role; a non-manager never gets these offered
 * (assembly-time filter). None mutate anything.
 */
abstract class ManagerTool extends Tool
{
    public const MANAGEMENT_ROLES = ['estate_admin', 'estate_manager'];

    public function __construct(protected ManagerData $data) {}

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => ['type' => 'string', 'description' => 'Optional ISO date range start'],
                'to' => ['type' => 'string', 'description' => 'Optional ISO date range end'],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'string', 'max:40'],
            'to' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function authorize(User $user, int $estateId): bool
    {
        return $user->hasAnyRole(self::MANAGEMENT_ROLES);
    }
}
