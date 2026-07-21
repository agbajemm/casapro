<?php

namespace App\Modules\AI\Tools;

use App\Models\User;
use App\Modules\AI\Tools\Concierge\BookAmenityTool;
use App\Modules\AI\Tools\Concierge\CreateAccessCodeTool;
use App\Modules\AI\Tools\Concierge\CreateTicketTool;
use App\Modules\AI\Tools\Concierge\GetAmenityAvailabilityTool;
use App\Modules\AI\Tools\Concierge\GetAnnouncementsTool;
use App\Modules\AI\Tools\Concierge\GetMyBalanceTool;
use App\Modules\AI\Tools\Concierge\GetWifiCardTool;
use App\Modules\AI\Tools\Manager\AmenityUsageTool;
use App\Modules\AI\Tools\Manager\GateActivityTool;
use App\Modules\AI\Tools\Manager\OccupancySummaryTool;
use App\Modules\AI\Tools\Manager\QueryArrearsTool;
use App\Modules\AI\Tools\Manager\StaffAttendanceTool;
use App\Modules\AI\Tools\Manager\TicketStatsTool;
use Illuminate\Contracts\Container\Container;

/**
 * Maps each surface to its tool set and enforces permission filtering at assembly
 * time (SECURITY.md b6 item 3): a tool the caller is not entitled to is never
 * offered to the model, so there is no client-visible "denied tool" and no
 * escalation path. The public tour surface carries NO tenant tools (item 16).
 */
class ToolRegistry
{
    /** @var array<string, array<int, class-string<Tool>>> */
    private const MAP = [
        'concierge' => [
            CreateAccessCodeTool::class,
            CreateTicketTool::class,
            GetMyBalanceTool::class,
            GetAmenityAvailabilityTool::class,
            BookAmenityTool::class,
            GetWifiCardTool::class,
            GetAnnouncementsTool::class,
        ],
        'manager_copilot' => [
            QueryArrearsTool::class,
            TicketStatsTool::class,
            GateActivityTool::class,
            OccupancySummaryTool::class,
            AmenityUsageTool::class,
            StaffAttendanceTool::class,
        ],
        'tour' => [],
        'tour_concierge' => [],
    ];

    public function __construct(private Container $container) {}

    /** @return array<int, Tool> every tool defined for a surface (unfiltered). */
    public function forSurface(string $surface): array
    {
        return array_map(
            fn (string $class) => $this->container->make($class),
            self::MAP[$surface] ?? [],
        );
    }

    /**
     * Permission-filtered tool set for a caller: only tools authorize() passes.
     *
     * @return array<int, Tool>
     */
    public function available(string $surface, ?User $user, int $estateId): array
    {
        if (! $user) {
            return [];
        }

        return array_values(array_filter(
            $this->forSurface($surface),
            fn (Tool $tool) => $tool->authorize($user, $estateId),
        ));
    }

    /** Find a permitted tool by name for a caller, or null. */
    public function resolve(string $surface, string $name, ?User $user, int $estateId): ?Tool
    {
        foreach ($this->available($surface, $user, $estateId) as $tool) {
            if ($tool->name() === $name) {
                return $tool;
            }
        }

        return null;
    }

    /** @param array<int, Tool> $tools @return array<int, array<string,mixed>> */
    public function definitions(array $tools): array
    {
        return array_map(fn (Tool $t) => $t->definition(), $tools);
    }
}
