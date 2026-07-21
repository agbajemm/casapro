<?php

use App\Modules\Push\Enums\PushCategory;
use App\Modules\Push\Messages\PushMessage;
use App\Modules\Push\Support\RedactionException;
use App\Modules\Push\Support\RedactionGuard;
use App\Modules\Push\Templates\PushTemplates;

it('holds the B3 redaction rule across every category template', function () {
    foreach (PushTemplates::catalogForTesting() as $name => $message) {
        expect(RedactionGuard::passes($message->getTitle(), $message->getBody()))
            ->toBeTrue("template {$name} leaked sensitive content: '{$message->getTitle()}' / '{$message->getBody()}'");
    }
});

it('rejects balances, codes, passwords, and OTPs', function (string $title, string $body) {
    expect(RedactionGuard::passes($title, $body))->toBeFalse();
})->with([
    'balance' => ['Balance update', 'Your balance is now ₦450,000'],
    'amount owed' => ['Invoice', 'You have an outstanding balance of NGN 120000'],
    'gate code' => ['Gate', 'Your gate code is 4821'],
    'access code' => ['Access', 'Use access code 7788 at the gate'],
    'otp' => ['Verify', 'Your OTP is 305912'],
    'pin' => ['Access', 'Your PIN is 9931'],
    'wifi password' => ['WiFi', 'The WiFi password is SunsetVilla2026'],
    'long digit run' => ['Receipt', 'Reference 55210834 paid'],
]);

it('lets redaction-safe copy through', function () {
    expect(RedactionGuard::passes('Guest at the gate', 'Your guest Chidinma has arrived.'))->toBeTrue();
    expect(RedactionGuard::passes('General', '3 new messages in General'))->toBeTrue();
    expect(RedactionGuard::passes('Overnight updates', 'You have 4 updates from last night.'))->toBeTrue();
});

it('throws when a message would leak, blocking any bypass of the templates', function () {
    $message = PushMessage::for(PushCategory::Money)
        ->title('Balance')
        ->body('Your balance is ₦9000');

    $message->assertRedactionSafe();
})->throws(RedactionException::class);
