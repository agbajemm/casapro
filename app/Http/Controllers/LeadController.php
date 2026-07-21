<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrator-owned marketing waitlist endpoint (PLAYBOOK Section 8 leads
 * table; R3 landing requirements: five fields or fewer, honeypot, throttle).
 */
class LeadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Honeypot: bots fill the invisible "website" field; drop silently.
        if ($request->filled('website')) {
            return response()->json(['data' => ['status' => 'ok']]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', 'in:exco,developer,other'],
            'unit_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        DB::table('leads')->insert([
            ...$validated,
            'source' => 'landing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => ['status' => 'ok']], 201);
    }
}
