<?php

namespace App\Modules\Access\Services;

use App\Models\User;
use App\Modules\Access\Events\GateVerified;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Support\SignedToken;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Support\Facades\URL;

/**
 * Gate verification (access.md 2.2, 3.2). Verifies a 6-digit code or a scanned QR
 * token and returns the full-screen verdict payload for the Gate Station flood UI.
 * Responses are uniform-time and leak no visitor PII beyond what the code carried
 * (SECURITY.md 8A.8, checklist 2). Every verdict writes a gate_log and fires
 * gate.verified for the Anomaly Sentinel.
 */
class GateVerificationService
{
    /** Uniform-time floor in microseconds (disabled under testing to keep the suite fast). */
    private const FLOOR_US = 120000;

    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $automation,
        private ScreeningService $screening,
    ) {}

    /**
     * @return array<string,mixed> the verdict payload
     */
    public function verify(User $guard, int $estateId, string $input, ?string $gate, ?string $photoPath): array
    {
        $start = microtime(true);

        $code = $this->resolve($estateId, $input);
        [$verdict, $reason] = $this->evaluate($code);

        $flag = null;
        if ($code && $code->visitor) {
            $flag = $this->screening->screen($estateId, name: $code->visitor->name, phone: $code->visitor->phone);
        }

        if ($verdict === 'allow' && $code) {
            $code->increment('uses');
        }

        $log = GateLog::create([
            'estate_id' => $estateId,
            'unit_id' => $code?->unit_id,
            'access_code_id' => $code?->id,
            'visitor_id' => $code?->visitor_id,
            'verified_by' => $guard->id,
            'direction' => 'in',
            'type' => str_starts_with($input, 'gate_') ? 'qr' : 'code',
            'verdict' => $verdict,
            'reason' => $reason,
            'visitor_name' => $verdict === 'allow' ? $code?->visitor?->name : null,
            'gate' => $gate,
            'photo_path' => $photoPath,
            'flag' => $flag,
            'entered_at' => $verdict === 'allow' ? now() : null,
        ]);

        $this->audit->write(
            action: 'gate.verified',
            estateId: $estateId,
            actorId: $guard->id,
            subjectType: 'gate_log',
            subjectId: $log->id,
            payload: ['verdict' => $verdict, 'reason' => $reason, 'unit_id' => $code?->unit_id],
        );

        $this->automation->dispatch(new GateVerified($estateId, [
            'log_id' => $log->id, 'verdict' => $verdict, 'unit_id' => $code?->unit_id,
        ]));

        $payload = $this->buildPayload($verdict, $reason, $code, $log, $flag);

        $this->uniformTime($start);

        return $payload;
    }

    private function resolve(int $estateId, string $input): ?AccessCode
    {
        $input = trim($input);

        if (str_starts_with($input, 'gate_')) {
            // A forged/malformed signature never matches a stored lookup hash.
            if (! SignedToken::isWellFormed($input)) {
                return null;
            }

            return AccessCode::withoutEstateScope()
                ->where('estate_id', $estateId)
                ->where('qr_token_hash', SignedToken::hash($input))
                ->with('visitor', 'unit')
                ->first();
        }

        $hash = hash_hmac('sha256', $estateId.'|'.$input, $this->key());

        return AccessCode::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('code_hash', $hash)
            ->with('visitor', 'unit')
            ->first();
    }

    /**
     * @return array{0:string,1:string}
     */
    private function evaluate(?AccessCode $code): array
    {
        if (! $code) {
            return ['deny', 'unknown'];
        }

        if ($code->status === 'revoked') {
            return ['deny', 'revoked'];
        }

        $now = now();

        if ($code->starts_at && $code->starts_at->isFuture()) {
            return ['deny', 'out_of_window'];
        }

        if ($code->ends_at && $code->ends_at->isPast()) {
            return ['deny', 'expired'];
        }

        if ($code->type === 'recurring' && ! $this->withinSchedule($code, $now)) {
            return ['deny', 'out_of_window'];
        }

        if ($code->isExhausted()) {
            return ['deny', 'exhausted'];
        }

        return ['allow', 'Valid code, within window'];
    }

    private function withinSchedule(AccessCode $code, \Illuminate\Support\Carbon $now): bool
    {
        $schedule = $code->schedule;
        if (! $schedule || empty($schedule['days'])) {
            return true;
        }

        $day = strtolower($now->format('D')); // mon, tue, ...
        $day = substr($day, 0, 3);
        if (! in_array($day, array_map('strtolower', $schedule['days']), true)) {
            return false;
        }

        if (! empty($schedule['from']) && ! empty($schedule['to'])) {
            $t = $now->format('H:i');

            return $t >= $schedule['from'] && $t <= $schedule['to'];
        }

        return true;
    }

    private function buildPayload(string $verdict, string $reason, ?AccessCode $code, GateLog $log, ?array $flag): array
    {
        if ($verdict === 'deny') {
            // Deny leaks no visitor PII beyond the deny reason (checklist 2).
            $payload = ['verdict' => 'deny', 'reason' => $reason, 'log_id' => $log->id];
            if ($flag) {
                $payload['flag'] = ['level' => $flag['level'], 'note' => $flag['note']];
            }

            return $payload;
        }

        $unit = $code?->unit;
        $visitor = $code?->visitor;

        // Entry-approval invariant (SECURITY.md 17 control 2, deliveries.md): a
        // valid `purpose: delivery` code is arrival-log-only, never an entry grant.
        // The Gate Station treats entry_grant=false as "log arrival, notify the
        // resident"; entry resolves to resident approval or standing policy.
        $isDelivery = $code?->purpose === 'delivery';

        $payload = [
            'verdict' => 'allow',
            'reason' => $reason,
            'purpose' => $code?->purpose,
            'entry_grant' => ! $isDelivery,
            'visitor' => $visitor ? [
                'name' => $visitor->name,
                'photo_url' => $visitor->photo_path ? URL::temporarySignedRoute(
                    'access.visitor.photo', now()->addMinutes(5), ['visitor' => $visitor->id]
                ) : null,
            ] : null,
            'unit' => $unit ? ['id' => $unit->id, 'label' => $unit->label, 'block' => $unit->block, 'floor' => $unit->floor] : null,
            'window' => ['valid_until' => $code?->ends_at?->toIso8601String()],
            'uses_remaining' => $code && $code->max_uses !== null ? max(0, $code->max_uses - $code->uses) : null,
            'log_id' => $log->id,
        ];

        if ($flag) {
            $payload['flag'] = ['level' => $flag['level'], 'note' => $flag['note']];
        }

        return $payload;
    }

    private function uniformTime(float $start): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $elapsed = (microtime(true) - $start) * 1_000_000;
        if ($elapsed < self::FLOOR_US) {
            usleep((int) (self::FLOOR_US - $elapsed));
        }
    }

    private function key(): string
    {
        $key = (string) config('app.key');

        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }
}
