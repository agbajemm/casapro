<?php

use App\Modules\Community\Models\Poll;
use App\Modules\Community\Models\PollOption;
use App\Modules\Community\Models\PollVote;
use App\Modules\Community\Models\PollVoter;
use App\Modules\Core\Models\AuditLog;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: polls and AGM voting (community.md, checklist items 11, 12).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-poll-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

/** Create a poll with two options directly and return [poll, optionId]. */
function community_poll(int $estateId, string $mode = 'one_per_person', bool $anonymous = false): array
{
    $poll = Poll::create([
        'estate_id' => $estateId, 'question' => 'Approve?', 'mode' => $mode,
        'anonymous' => $anonymous, 'status' => 'open',
    ]);
    $option = PollOption::create([
        'estate_id' => $estateId, 'poll_id' => $poll->id, 'label' => 'Approve', 'position' => 0,
    ]);
    PollOption::create([
        'estate_id' => $estateId, 'poll_id' => $poll->id, 'label' => 'Reject', 'position' => 1,
    ]);

    return [$poll, $option->id];
}

it('Community lets a manager create a poll and a member vote', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $body = $this->withToken(b2_token($manager))
        ->postJson('/api/v1/polls', ['data' => [
            'question' => 'Approve the 2027 budget?',
            'options' => [['label' => 'Approve'], ['label' => 'Reject']],
            'mode' => 'one_per_unit',
            'anonymous' => false,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->json('data');

    $optionId = $body['options'][0]['option_id'];

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/polls/'.$body['id'].'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.recorded', true);
});

it('Community rejects a vote from a non-member (403)', function () {
    [$poll, $optionId] = community_poll($this->estate->id);
    $stranger = App\Models\User::create(['name' => 'Stranger', 'email' => 'stranger@x.test', 'password' => 'secretpass123']);

    $this->withToken(b2_token($stranger))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertForbidden();
});

it('Community blocks a second ballot from the same unit under one_per_unit (409)', function () {
    [$poll, $optionId] = community_poll($this->estate->id, 'one_per_unit');
    $a = b2_member($this->estate, 'resident', $this->unit);
    $b = b2_member($this->estate, 'resident', $this->unit); // same unit occupancy

    $this->withToken(b2_token($a))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertCreated();

    // A different occupant of the same unit is blocked.
    $this->withToken(b2_token($b))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertStatus(409)
        ->assertJsonPath('error.message', 'This unit has already voted.');
});

it('Community blocks a second ballot from the same person under one_per_person (409)', function () {
    [$poll, $optionId] = community_poll($this->estate->id, 'one_per_person');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertCreated();

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertStatus(409);
});

it('Community stores no voter reference on an anonymous ballot yet still blocks double voting', function () {
    [$poll, $optionId] = community_poll($this->estate->id, 'one_per_unit', anonymous: true);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertCreated();

    // The ballot carries NO voter identity.
    $ballot = PollVote::query()->where('poll_id', $poll->id)->first();
    expect($ballot->voter_id)->toBeNull()
        ->and($ballot->unit_id)->toBeNull();

    // The has-voted marker lives only in poll_voters and blocks a second vote.
    expect(PollVoter::query()->where('poll_id', $poll->id)->count())->toBe(1);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/polls/'.$poll->id.'/vote', ['data' => ['option_id' => $optionId]], b2_headers($this->estate))
        ->assertStatus(409);
});

it('Community requires an armed step-up to certify a poll, and audits it', function () {
    [$poll] = community_poll($this->estate->id, 'one_per_person');
    $manager = b2_member($this->estate, 'estate_manager');

    // No armed step-up window -> RequireStepUp denies at 403.
    $this->withToken(b2_token($manager, steppedUp: false))
        ->postJson('/api/v1/polls/'.$poll->id.'/certify', ['data' => []], b2_headers($this->estate))
        ->assertForbidden();

    // With an armed window the certification freezes the tally and audits.
    $this->withToken(b2_token($manager, steppedUp: true))
        ->postJson('/api/v1/polls/'.$poll->id.'/certify', ['data' => []], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.certified', true);

    expect(Poll::query()->find($poll->id)->status)->toBe('certified')
        ->and(AuditLog::query()->where('action', 'poll.certified')->exists())->toBeTrue();
});
