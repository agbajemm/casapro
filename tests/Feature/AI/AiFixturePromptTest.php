<?php

use App\Modules\AI\Prompts\ConciergePrompt;
use App\Modules\AI\Prompts\DunningPrompt;
use App\Modules\AI\Prompts\TriagePrompt;
use App\Modules\AI\Prompts\Vision\MeterSnapPrompt;
use App\Modules\AI\Support\JsonExtractor;
use App\Modules\AI\Tools\ToolRegistry;

/*
 * SECURITY.md b6 item 18: fixture-based tests assert tool-schema shape and
 * JSON-mode outputs against RECORDED fixtures, never the live API. No key needed.
 */

function fixture(string $name): string
{
    return file_get_contents(base_path('tests/Fixtures/ai/'.$name));
}

it('exposes every concierge tool with a well-formed JSON-schema definition', function () {
    $tools = app(ToolRegistry::class)->forSurface('concierge');
    expect($tools)->toHaveCount(7);

    foreach ($tools as $tool) {
        $def = $tool->definition();
        expect($def)->toHaveKeys(['name', 'description', 'input_schema']);
        expect($def['input_schema']['type'])->toBe('object');
        expect($def['name'])->toBeString()->not->toBeEmpty();
    }
});

it('parses the recorded triage JSON-mode output into the contract shape', function () {
    $parsed = app(JsonExtractor::class)->object(fixture('triage_output.json'));

    expect($parsed)->toHaveKeys(['category', 'priority', 'emergency', 'draft_response']);
    expect($parsed['emergency'])->toBeBool();
    expect($parsed['priority'])->toBeIn(['low', 'normal', 'high', 'emergency']);
});

it('parses the recorded dunning and meter fixtures', function () {
    $dunning = app(JsonExtractor::class)->object(fixture('dunning_output.json'));
    expect($dunning)->toHaveKeys(['subject', 'body']);

    $meter = app(JsonExtractor::class)->object(fixture('meter_snap_output.json'));
    expect($meter)->toHaveKeys(['reading', 'confidence']);
    expect($meter['confidence'])->toBeFloat();
});

it('keeps prompts as versioned classes with non-empty instructions', function () {
    foreach ([ConciergePrompt::class, TriagePrompt::class, DunningPrompt::class, MeterSnapPrompt::class] as $class) {
        $prompt = app($class);
        expect($prompt->version())->toBeString()->not->toBeEmpty();
        expect($prompt->surface())->toBeString()->not->toBeEmpty();
        expect($prompt->instruction())->toBeString()->not->toBeEmpty();
    }
});
