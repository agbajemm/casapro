<?php

namespace App\Modules\Core\Automation;

/**
 * Evaluates a rule's conditions json against an event payload (PLAYBOOK 7A).
 * Shape: { "match": "all|any", "rules": [ {"field","op","value"} ] }.
 * Empty or missing conditions always pass. Operators: eq, neq, gt, gte, lt, lte,
 * in, contains.
 */
class ConditionEvaluator
{
    public function passes(?array $conditions, array $payload): bool
    {
        if (empty($conditions) || empty($conditions['rules'])) {
            return true;
        }

        $match = $conditions['match'] ?? 'all';
        $results = array_map(
            fn ($rule) => $this->evaluate($rule, $payload),
            $conditions['rules']
        );

        return $match === 'any'
            ? in_array(true, $results, true)
            : ! in_array(false, $results, true);
    }

    private function evaluate(array $rule, array $payload): bool
    {
        $actual = data_get($payload, $rule['field'] ?? '');
        $expected = $rule['value'] ?? null;

        return match ($rule['op'] ?? 'eq') {
            'eq' => $actual == $expected,
            'neq' => $actual != $expected,
            'gt' => $actual > $expected,
            'gte' => $actual >= $expected,
            'lt' => $actual < $expected,
            'lte' => $actual <= $expected,
            'in' => is_array($expected) && in_array($actual, $expected, false),
            'contains' => is_array($actual) && in_array($expected, $actual, false),
            default => false,
        };
    }
}
