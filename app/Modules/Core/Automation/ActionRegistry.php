<?php

namespace App\Modules\Core\Automation;

use App\Modules\Core\Automation\Actions\ActionContext;
use App\Modules\Core\Automation\Actions\AuditAction;
use App\Modules\Core\Automation\Actions\NotifyRoleAction;
use App\Modules\Core\Automation\Actions\OpenClearanceChecklistAction;
use App\Modules\Core\Automation\Actions\RevocationSweepAction;

/**
 * Maps automation action `type` strings to handlers (PLAYBOOK 7A). B1 ships the
 * platform-level handlers; downstream modules register their own via register()
 * on the shared singleton (bound in the Core module api.php) so rules can compose
 * actions across modules. Each handler is an invokable taking (params, context).
 */
class ActionRegistry
{
    /** @var array<string, callable> */
    private array $handlers = [];

    public function __construct()
    {
        $this->register('notify_role', new NotifyRoleAction);
        $this->register('audit', new AuditAction);
        $this->register('open_clearance_checklist', new OpenClearanceChecklistAction);
        $this->register('revocation_sweep', new RevocationSweepAction);
        // no-op placeholders so stock rules referencing downstream modules run
        // cleanly until those modules register real handlers.
        $this->register('noop', fn (array $p, ActionContext $c) => ['handled' => 'noop']);
    }

    public function register(string $type, callable $handler): void
    {
        $this->handlers[$type] = $handler;
    }

    public function has(string $type): bool
    {
        return isset($this->handlers[$type]);
    }

    /**
     * @param  array<string,mixed>  $params
     * @return array<string,mixed>
     */
    public function run(string $type, array $params, ActionContext $context): array
    {
        if (! $this->has($type)) {
            return ['type' => $type, 'status' => 'unhandled'];
        }

        $result = ($this->handlers[$type])($params, $context);

        return ['type' => $type, 'status' => 'done', 'result' => $result];
    }
}
