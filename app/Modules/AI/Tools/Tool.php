<?php

namespace App\Modules\AI\Tools;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;

/**
 * A permission-checked, schema-validated tool executed server-side under the
 * conversation user's own permissions (ai.md 4, SECURITY.md b6 items 2-6). The
 * model can never escalate:
 *  - authorize() is the assembly-time permission filter (an unpermitted tool is
 *    never offered to the model, so there is no client-visible "denied tool"),
 *  - rules() schema-validate the model's arguments server-side before execute(),
 *  - mutating tools additionally re-run the object-ownership check in execute()
 *    (SEC-P2-14) so a model-named unit cannot widen scope.
 */
abstract class Tool
{
    abstract public function name(): string;

    abstract public function description(): string;

    /** JSON Schema input_schema advertised to the model. */
    abstract public function schema(): array;

    /** Laravel validation rules mirroring the schema, enforced server-side. */
    abstract public function rules(): array;

    /** Assembly-time permission filter. Return false to withhold the tool entirely. */
    abstract public function authorize(User $user, int $estateId): bool;

    /** Execute with already-validated input. */
    abstract public function execute(User $user, int $estateId, array $input): ToolResult;

    public function isMutating(): bool
    {
        return false;
    }

    /** The tool definition block for the Messages API. */
    public function definition(): array
    {
        return [
            'name' => $this->name(),
            'description' => $this->description(),
            'input_schema' => $this->schema(),
        ];
    }
}
