<?php

use App\Modules\Push\Support\RedactionGuard;
use App\Modules\Push\Templates\PushTemplates;

it('routes delivery templates to the access.delivery deep link and collapses per delivery', function () {
    foreach ([
        PushTemplates::deliveryArrived('Jumia', 700, false, 3),
        PushTemplates::deliveryInCustody('the gate house', 700, 3),
        PushTemplates::deliveryCollected(700, 3),
    ] as $message) {
        expect($message->category->value)->toBe('access');
        expect($message->getRoute())->toBe('/access/deliveries/700');
        expect($message->getCollapseKey())->toBe('delivery-700');
    }
});

it('puts only perishable arrivals in the urgent set (Addendum C4)', function () {
    // Perishable/food bypasses quiet hours; an ordinary parcel does not.
    expect(PushTemplates::deliveryArrived('Chowdeck', 700, true, 3)->isUrgent())->toBeTrue();
    expect(PushTemplates::deliveryArrived('Jumia', 700, false, 3)->isUrgent())->toBeFalse();

    // Custody reminder and collection confirmation are held during quiet hours.
    expect(PushTemplates::deliveryInCustody('the gate house', 700, 3)->isUrgent())->toBeFalse();
    expect(PushTemplates::deliveryCollected(700, 3)->isUrgent())->toBeFalse();
});

it('keeps courier names but redacts a phone number leak', function () {
    $safe = PushTemplates::deliveryArrived('Chowdeck', 700, true, 3);
    expect(RedactionGuard::passes($safe->getTitle(), $safe->getBody()))->toBeTrue();
    expect($safe->getBody())->toContain('Chowdeck');

    // A courier field carrying a phone number would trip the central guard.
    // Local format (0 + ten digits), built from the fixture helper.
    $leak = PushTemplates::deliveryArrived('Rider 0'.substr(testPhone(31234567), 4), 700, true, 3);
    expect(RedactionGuard::passes($leak->getTitle(), $leak->getBody()))->toBeFalse();
});
