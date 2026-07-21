<?php

use App\Modules\AI\Prompts\ConciergePrompt;
use App\Modules\AI\Services\AiCache;
use App\Modules\AI\Services\AiMeter;
use App\Modules\AI\Services\EstateContextBuilder;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Tools\ToolRegistry;

/* PLAYBOOK 7B: prompt caching (static-first, breakpoint cap), app-layer cache, metering. */

it('assembles static-first with cache breakpoints within the platform cap', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    bindTenant($estate);

    $request = app(PromptAssembler::class)->assemble(
        app(ConciergePrompt::class),
        $estate->id,
        [['role' => 'user', 'content' => 'hello']],
    );

    // Order: safety, then surface instruction, then estate context.
    expect($request->systemBlocks[0]['text'])->toContain('Safety rules');
    expect($request->systemBlocks[2]['text'])->toContain('Estate context');

    $breakpoints = collect($request->systemBlocks)->filter(fn ($b) => isset($b['cache_control']))->count();
    expect($breakpoints)->toBeLessThanOrEqual((int) config('ai.cache.max_breakpoints'));
});

it('reserves a breakpoint slot for tool definitions and stays within the cap', function () {
    config()->set('ai.key', 'test-key');
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);

    $tools = app(ToolRegistry::class)->available('manager_copilot', $manager, $estate->id);
    $defs = app(ToolRegistry::class)->definitions($tools);

    $request = app(PromptAssembler::class)->assemble(
        app(\App\Modules\AI\Prompts\ManagerCopilotPrompt::class),
        $estate->id,
        [['role' => 'user', 'content' => 'arrears?']],
        $defs,
    );

    $breakpoints = collect($request->systemBlocks)->filter(fn ($b) => isset($b['cache_control']))->count();
    expect($breakpoints)->toBeLessThanOrEqual((int) config('ai.cache.max_breakpoints') - 1);
});

it('produces a byte-stable versioned estate context block', function () {
    $estate = makeEstate();
    bindTenant($estate);

    $a = app(EstateContextBuilder::class)->build($estate->id);
    $b = app(EstateContextBuilder::class)->build($estate->id);

    expect($a['text'])->toBe($b['text']);
    expect($a['cache_control']['type'])->toBe('ephemeral');
    expect($a['text'])->toContain(EstateContextBuilder::CONTEXT_VERSION);
});

it('serves deterministic tasks from the app-layer cache on the second call', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $cache = app(AiCache::class);

    $calls = 0;
    $compute = function () use (&$calls) {
        $calls++;

        return ['value' => 'x'];
    };

    $first = $cache->remember($estate->id, 'model-a', 'v1', 'same-input', $compute);
    $second = $cache->remember($estate->id, 'model-a', 'v1', 'same-input', $compute);

    expect($calls)->toBe(1);
    expect($first['_cached'])->toBeFalse();
    expect($second['_cached'])->toBeTrue();
});

it('meters usage including cache read and write tokens', function () {
    $estate = makeEstate();
    bindTenant($estate);

    app(AiMeter::class)->record($estate->id, 'concierge', config('ai.models.core'), [
        'input_tokens' => 1000,
        'output_tokens' => 200,
        'cache_read_input_tokens' => 700,
        'cache_creation_input_tokens' => 100,
    ]);

    $row = \App\Modules\AI\Models\AiUsageDaily::where('estate_id', $estate->id)->first();
    expect($row->cache_read_tokens)->toBe(700);
    expect($row->cache_write_tokens)->toBe(100);
    expect(app(AiMeter::class)->usedTokensToday($estate->id))->toBe(1200);
});
