<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\StoreVisitorRequest;
use App\Modules\Access\Models\Visitor;
use App\Modules\Access\Policies\VisitorPolicy;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\UploadService;
use Illuminate\Http\JsonResponse;

/** Standalone visitor profile create (access.md 2.1). */
class VisitorController extends ApiController
{
    use HandlesModuleAuth;

    public function store(StoreVisitorRequest $request, UploadService $uploads): JsonResponse
    {
        if (! $this->policyAllows($request, VisitorPolicy::class, 'create')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        $estateId = Access::estateId();

        $photoPath = null;
        if (! empty($data['photo_upload_token'])) {
            $row = $uploads->consume($request->user(), $data['photo_upload_token'], 'gate');
            $photoPath = 'estates/'.$estateId.'/gate/'.$row->id.'.jpg';
        }

        $visitor = Visitor::create([
            'estate_id' => $estateId,
            'created_by' => $request->user()->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return $this->data([
            'id' => $visitor->id,
            'name' => $visitor->name,
            'phone' => $visitor->phone,
        ], status: 201);
    }
}
