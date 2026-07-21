<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\ReportRequest;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Policies\ReportPolicy;
use App\Modules\Messaging\Services\MessageService;
use Illuminate\Http\JsonResponse;

class ReportController extends ApiController
{
    public function __construct(private MessageService $service) {}

    /** POST /messages/{id}/report: feeds moderation + AI triage. */
    public function store(ReportRequest $request, Message $message): JsonResponse
    {
        if (! app(ReportPolicy::class)->create($request->user(), $message)) {
            abort(403, 'You are not a member of this channel.');
        }

        $report = $this->service->report($message, $request->user(), $request->reason());

        return $this->data([
            'id' => $report->id,
            'status' => $report->status,
            'ai_triage' => $report->ai_triage,
        ], status: 201);
    }
}
