<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Http\Requests\CastVoteRequest;
use App\Modules\Community\Models\Poll;
use App\Modules\Community\Models\PollOption;
use App\Modules\Community\Models\PollVote;
use App\Modules\Community\Models\PollVoter;
use App\Modules\Community\Policies\VotePolicy;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Casting an AGM ballot (community.md, checklist item 11). Only active members vote.
 * one_per_unit allows a single ballot per unit; one_per_person a single ballot per
 * person. A has-voted marker in poll_voters is the double-vote backstop; when the
 * poll is anonymous the ballot row itself carries NO voter reference, so results are
 * unlinkable while double voting is still blocked.
 */
class VoteController extends ApiController
{
    use HandlesModuleAuth;

    public function cast(Request $request, int $id, CastVoteRequest $voteRequest): JsonResponse
    {
        $poll = Poll::find($id);

        if (! $poll) {
            return $this->error('not_found', 'Poll not found.', [], 404);
        }

        // Only an active member may vote (non-member -> 403).
        if (! $this->policyAllows($request, VotePolicy::class, 'cast', $poll)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ($poll->status !== 'open') {
            return $this->error('conflict', 'This poll is closed.', [], 409);
        }

        $option = PollOption::query()->where('poll_id', $poll->id)
            ->where('id', $voteRequest->validated()['option_id'])->first();

        if (! $option) {
            return $this->error('validation_failed', 'That option does not belong to this poll.', ['option_id' => 'invalid'], 422);
        }

        $user = $request->user();
        $estateId = (int) $poll->estate_id;

        // Build the has-voted marker key by mode.
        if ($poll->mode === 'one_per_unit') {
            $unitId = CommunityAccess::activeUnitId($user, $estateId);

            if (! $unitId) {
                return $this->error('forbidden', 'A unit occupancy is required to vote in this poll.', [], 403);
            }

            $voterHash = 'unit:'.$unitId;
            $conflictMessage = 'This unit has already voted.';
        } else {
            $unitId = CommunityAccess::activeUnitId($user, $estateId);
            $voterHash = 'user:'.$user->id;
            $conflictMessage = 'You have already voted.';
        }

        try {
            $confirmed = DB::transaction(function () use ($poll, $option, $user, $estateId, $unitId, $voterHash, $conflictMessage) {
                // Lock the poll row to serialize concurrent ballots.
                Poll::query()->lockForUpdate()->find($poll->id);

                $already = PollVoter::query()
                    ->where('poll_id', $poll->id)
                    ->where('voter_hash', $voterHash)
                    ->exists();

                if ($already) {
                    return ['conflict' => true, 'message' => $conflictMessage];
                }

                // The marker always carries identity (kept apart from the ballot).
                PollVoter::create([
                    'estate_id' => $estateId,
                    'poll_id' => $poll->id,
                    'voter_hash' => $voterHash,
                    'user_id' => $user->id,
                    'unit_id' => $unitId,
                ]);

                // The ballot: anonymous polls store no voter reference.
                PollVote::create([
                    'estate_id' => $estateId,
                    'poll_id' => $poll->id,
                    'option_id' => $option->id,
                    'voter_id' => $poll->anonymous ? null : $user->id,
                    'unit_id' => $poll->anonymous ? null : $unitId,
                ]);

                PollOption::query()->where('id', $option->id)->increment('votes_count');

                return ['conflict' => false];
            });
        } catch (QueryException $e) {
            // Unique (poll_id, voter_hash) backstop behind the app-level lock.
            return $this->error('conflict', $conflictMessage, [], 409);
        }

        if ($confirmed['conflict']) {
            return $this->error('conflict', $confirmed['message'], [], 409);
        }

        return $this->data([
            'poll_id' => $poll->id,
            'recorded' => true,
        ], status: 201);
    }
}
