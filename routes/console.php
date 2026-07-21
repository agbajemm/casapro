<?php

use App\Modules\Core\Automation\ScheduleRegistrar;
use Illuminate\Console\Scheduling\Schedule;

/*
 * Orchestrator-owned scheduler wiring (PLAYBOOK 7A). ScheduleRegistrar is the
 * single canonical registry; modules register recurring jobs through it and
 * never edit this file. Command classes register in bootstrap/app.php
 * (withCommands).
 */

app()->booted(function () {
    (new ScheduleRegistrar)(app(Schedule::class));
});
