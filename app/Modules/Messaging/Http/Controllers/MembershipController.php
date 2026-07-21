<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Http\Requests\AddMembersRequest;
use App\Modules\Messaging\Http\Requests\SetMemberRoleRequest;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Policies\MembershipPolicy;
use App\Modules\Messaging\Services\ChannelMembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends ApiController
{
    public function __construct(private ChannelMembershipService $memberships) {}

    /** POST /channels/{id}/members: admin add member(s). */
    public function store(AddMembersRequest $request, Channel $channel): JsonResponse
    {
        $this->authorizeChannel('add', $channel);

        $added = [];
        foreach ($request->userIds() as $userId) {
            $member = $this->memberships->addMember($channel, $userId, joinedVia: 'manual', actorId: $request->user()->id);
            $added[] = ['user_id' => $member->user_id, 'role' => $member->role];
        }

        return $this->data(['added' => $added], status: 201);
    }

    /** DELETE /channels/{id}/members/{userId}: admin remove; audited. */
    public function destroy(Request $request, Channel $channel, int $userId): JsonResponse
    {
        $this->authorizeChannel('remove', $channel);

        $this->memberships->removeMember($channel, $userId, actorId: $request->user()->id);

        return $this->data(['removed' => $userId]);
    }

    /** PATCH /channels/{id}/members/{userId}: grant/revoke channel_admin. */
    public function update(SetMemberRoleRequest $request, Channel $channel, int $userId): JsonResponse
    {
        $this->authorizeChannel('setRole', $channel);

        $member = $this->memberships->setRole($channel, $userId, $request->role(), actorId: $request->user()->id);

        return $this->data(['user_id' => $member->user_id, 'role' => $member->role]);
    }

    /** GET /channels/{id}/members?search=: mention autocomplete, CO-MEMBERS ONLY. */
    public function search(Request $request, Channel $channel): JsonResponse
    {
        $this->authorizeChannel('search', $channel);

        $term = trim((string) $request->query('search', ''));

        $memberIds = ChannelMember::where('channel_id', $channel->id)->pluck('user_id');

        $users = \App\Models\User::whereIn('id', $memberIds)
            ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get();

        $rows = ChannelMember::where('channel_id', $channel->id)
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');

        $data = $users->map(fn ($u) => [
            'user_id' => $u->id,
            'name' => $u->name,
            'unit' => null,
            'role' => $rows->get($u->id)?->role ?? 'member',
        ])->values();

        return $this->data($data);
    }

    private function authorizeChannel(string $ability, Channel $channel): void
    {
        if (! app(MembershipPolicy::class)->{$ability}($this->user(), $channel)) {
            abort(403, 'You cannot manage members of this channel.');
        }
    }

    private function user(): \App\Models\User
    {
        return request()->user();
    }
}
