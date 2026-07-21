<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\Estate;
use Illuminate\Database\Seeder;

/**
 * Stock automation rules shipped ON by default (PLAYBOOK 7A). Idempotent.
 */
class AutomationSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        $stock = [
            [
                'name' => 'Booking confirmed: provision stayer stack',
                'trigger' => 'booking.confirmed',
                'actions' => [
                    ['type' => 'notify_role', 'role' => 'estate_manager', 'category' => 'access', 'title' => 'New booking to provision'],
                    ['type' => 'noop'],
                ],
            ],
            [
                'name' => 'Occupancy closing: open clearance and prompt revocation',
                'trigger' => 'occupancy.closing',
                'actions' => [
                    ['type' => 'open_clearance_checklist'],
                    ['type' => 'notify_role', 'role' => 'estate_manager', 'category' => 'access', 'title' => 'Occupancy closing: clearance opened'],
                ],
            ],
            [
                'name' => 'Occupancy closed: revocation sweep',
                'trigger' => 'occupancy.closed',
                'actions' => [
                    ['type' => 'revocation_sweep'],
                ],
            ],
            [
                'name' => 'Invoice overdue: engage dunning ladder',
                'trigger' => 'invoice.overdue',
                'actions' => [
                    ['type' => 'notify_role', 'role' => 'accountant', 'category' => 'money', 'title' => 'Invoice overdue: dunning engaged'],
                ],
            ],
        ];

        foreach ($stock as $rule) {
            AutomationRule::withoutEstateScope()->firstOrCreate(
                ['estate_id' => $estate->id, 'trigger' => $rule['trigger'], 'name' => $rule['name']],
                [
                    'actions' => $rule['actions'],
                    'conditions' => null,
                    'status' => 'active',
                    'is_stock' => true,
                ],
            );
        }
    }
}
