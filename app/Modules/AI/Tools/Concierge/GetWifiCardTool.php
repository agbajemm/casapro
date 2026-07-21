<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Contracts\WifiCards;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/**
 * get_wifi_card (PLAYBOOK 7 feature 1). Read-only. The password is never returned
 * to the model or logged; only the card metadata and a reveal deep link.
 */
class GetWifiCardTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private WifiCards $wifi,
    ) {}

    public function name(): string
    {
        return 'get_wifi_card';
    }

    public function description(): string
    {
        return 'Get the resident\'s WiFi card details (SSID and a reveal link, never the password).';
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
        $card = $this->wifi->cardForCaller($user, $estateId);

        return ToolResult::ok(
            data: ['ssid' => $card['ssid'], 'has_password' => $card['has_password']],
            summary: 'WiFi card read',
            deepLink: $card['reveal_deep_link'] ?? null,
        );
    }
}
