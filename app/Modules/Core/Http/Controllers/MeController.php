<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /** GET /api/v1/me */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'locale' => $user->locale,
            ],
        ]);
    }

    /** GET /api/v1/me/estates: powers the Flutter estate switcher (PLAYBOOK 4.3). */
    public function estates(Request $request): JsonResponse
    {
        $estates = $request->user()->estates()
            ->wherePivot('status', 'active')
            ->get()
            ->map(fn ($estate) => [
                'id' => $estate->id,
                'slug' => $estate->slug,
                'name' => $estate->name,
                'type' => $estate->type,
                'role' => $estate->pivot->role,
            ])
            ->values();

        return response()->json(['data' => $estates]);
    }

    /** GET /api/v1/me/occupancies */
    public function occupancies(Request $request): JsonResponse
    {
        $occupancies = $request->user()->occupancies()
            ->where('status', 'active')
            ->with(['unit' => fn ($q) => $q->withoutGlobalScope('estate')])
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'estate_id' => $o->estate_id,
                'unit_id' => $o->unit_id,
                'unit_label' => $o->unit?->label,
                'role' => $o->role,
                'starts_at' => $o->starts_at?->toIso8601String(),
                'ends_at' => $o->ends_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $occupancies]);
    }
}
