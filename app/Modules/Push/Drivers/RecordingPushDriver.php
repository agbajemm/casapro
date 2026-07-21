<?php

namespace App\Modules\Push\Drivers;

use App\Support\Drivers\PushDriver;

/**
 * Test double bound in place of the container PushDriver so tests can assert the
 * exact payload shape, redaction, quiet-hours holds, collapse keys, and token
 * pruning (Addendum B B2, checklist items 6, 9). It records every send and lets a
 * test designate tokens as provider-invalid via markInvalid(), so send() returns
 * false for them and the dispatcher prunes the device row, exactly as a real FCM
 * UNREGISTERED response would. Lives inside the Push module (app/Support is
 * orchestrator-owned), and is bound only in tests, never in app runtime.
 *
 * @phpstan-type Recorded array{token:string,title:string,body:string,data:array}
 */
class RecordingPushDriver implements PushDriver
{
    /** @var list<Recorded> */
    public array $sends = [];

    /** @var array<string,bool> tokens the provider rejects as invalid */
    private array $invalidTokens = [];

    public function markInvalid(string ...$tokens): void
    {
        foreach ($tokens as $token) {
            $this->invalidTokens[$token] = true;
        }
    }

    public function send(string $deviceToken, string $title, string $body, array $data = []): bool
    {
        $accepted = ! isset($this->invalidTokens[$deviceToken]);

        $this->sends[] = [
            'token' => $deviceToken,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ];

        return $accepted;
    }

    /** @return array<string,bool> */
    public function sendToMany(array $deviceTokens, string $title, string $body, array $data = []): array
    {
        $results = [];
        foreach ($deviceTokens as $token) {
            $results[$token] = $this->send($token, $title, $body, $data);
        }

        return $results;
    }

    /** All recorded sends (helper for assertions). @return list<Recorded> */
    public function all(): array
    {
        return $this->sends;
    }

    /** The single most recent send, or null. @return Recorded|null */
    public function last(): ?array
    {
        return end($this->sends) ?: null;
    }

    public function count(): int
    {
        return count($this->sends);
    }

    /** Collapse keys seen across all sends (for coalescing assertions). */
    public function collapseKeys(): array
    {
        return array_values(array_filter(array_map(
            fn (array $s) => $s['data']['data']['collapse_key'] ?? null,
            $this->sends,
        )));
    }
}
