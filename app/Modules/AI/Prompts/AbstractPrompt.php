<?php

namespace App\Modules\AI\Prompts;

abstract class AbstractPrompt implements Prompt
{
    public function version(): string
    {
        return 'v1';
    }

    public function exemplars(): array
    {
        return [];
    }

    /** The instruction as a cacheable system block. */
    public function block(): array
    {
        return [
            'type' => 'text',
            'text' => $this->instruction(),
            'cache_control' => ['type' => 'ephemeral'],
        ];
    }
}
