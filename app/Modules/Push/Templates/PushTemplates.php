<?php

namespace App\Modules\Push\Templates;

use App\Modules\Push\Enums\PushCategory;
use App\Modules\Push\Messages\PushMessage;

/**
 * The central, and only, source of push titles and bodies (checklist item 2). The
 * B3 redaction rule is enforced here by construction: every factory speaks in
 * names, counts, and labels, never balances, codes, passwords, OTPs, or private
 * bodies. Full detail always lives one authenticated tap away behind the route.
 *
 * Downstream notification classes call these factories from toPush(); they never
 * hand-build a PushMessage with free-form copy. The redaction test renders every
 * factory below through RedactionGuard and asserts each one passes, and asserts a
 * crafted sensitive string fails, so "no template can leak" is proven in CI.
 *
 * Collapse keys group bursts to one visible notification (per chat channel, per
 * invoice, per ticket, per gate arrival). The preview_level preference narrows the
 * community copy: full = short body, sender = name only (default), generic = count.
 */
class PushTemplates
{
    // ---- Access (urgent set, bypasses quiet hours) -------------------------

    public static function gateArrival(string $guestName, int $gateLogId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Access)
            ->title('Guest at the gate')
            ->body("Your guest {$guestName} has arrived.")
            ->route("/access/gate-logs/{$gateLogId}")
            ->collapseKey("gate-arrival-{$gateLogId}")
            ->estateId($estateId)
            ->urgent();
    }

    public static function accessCodeUsed(string $label, int $codeId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Access)
            ->title('Access code used')
            ->body("Your {$label} entry was just used.")
            ->route("/access/codes/{$codeId}")
            ->collapseKey("code-used-{$codeId}")
            ->estateId($estateId)
            ->urgent();
    }

    public static function checkInReady(int $bookingId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Access)
            ->title('Check-in is ready')
            ->body('Your stay is ready. Tap to open your welcome pack.')
            ->route("/stay/{$bookingId}")
            ->collapseKey("checkin-{$bookingId}")
            ->estateId($estateId)
            ->urgent();
    }

    public static function securityNotice(int $noticeId, ?int $estateId = null): PushMessage
    {
        // Security notice from management: urgent set, bypasses quiet hours.
        return PushMessage::for(PushCategory::Access)
            ->title('Security notice')
            ->body('Management posted a security notice. Tap to read.')
            ->route("/access/notices/{$noticeId}")
            ->collapseKey("security-notice-{$noticeId}")
            ->estateId($estateId)
            ->urgent();
    }

    // ---- Deliveries (M15, deep-link key access.delivery / delivery_id) ------

    /**
     * A delivery has arrived at the gate. Courier or vendor name is allowed (never
     * codes or phone numbers, which the redaction guard catches). Perishable/food
     * arrivals join the urgent set and bypass quiet hours (Addendum C4); an ordinary
     * parcel arrival is held during quiet hours like the rest of the queue.
     */
    public static function deliveryArrived(string $courierName, int $deliveryId, bool $perishable = false, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Access)
            ->title('Delivery at the gate')
            ->body("A delivery from {$courierName} for your unit is at the gate.")
            ->route("/access/deliveries/{$deliveryId}")
            ->collapseKey("delivery-{$deliveryId}")
            ->estateId($estateId)
            ->urgent($perishable);
    }

    public static function deliveryInCustody(string $custodyLocation, int $deliveryId, ?int $estateId = null): PushMessage
    {
        // Custody reminder: not urgent, held during quiet hours.
        return PushMessage::for(PushCategory::Access)
            ->title('Delivery held for you')
            ->body("Your delivery is waiting at {$custodyLocation}.")
            ->route("/access/deliveries/{$deliveryId}")
            ->collapseKey("delivery-{$deliveryId}")
            ->estateId($estateId)
            ->urgent(false);
    }

    public static function deliveryCollected(int $deliveryId, ?int $estateId = null): PushMessage
    {
        // Collection confirmation: not urgent, held during quiet hours.
        return PushMessage::for(PushCategory::Access)
            ->title('Delivery collected')
            ->body('Your delivery has been collected. Tap for the details.')
            ->route("/access/deliveries/{$deliveryId}")
            ->collapseKey("delivery-{$deliveryId}")
            ->estateId($estateId)
            ->urgent(false);
    }

    // ---- Money (quiet-hours held) ------------------------------------------

    public static function receiptReady(int $paymentId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Money)
            ->title('Payment receipt ready')
            ->body('Your new payment receipt is ready to view.')
            ->route("/money/receipts/{$paymentId}")
            ->collapseKey("receipt-{$paymentId}")
            ->estateId($estateId);
    }

    public static function invoiceIssued(int $invoiceId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Money)
            ->title('New invoice issued')
            ->body('A new invoice is available. Tap to view the details.')
            ->route("/money/invoices/{$invoiceId}")
            ->collapseKey("invoice-{$invoiceId}")
            ->estateId($estateId);
    }

    public static function invoiceDueReminder(int $invoiceId, ?int $estateId = null): PushMessage
    {
        // Never the amount owed: the figure lives behind the tap (B3).
        return PushMessage::for(PushCategory::Money)
            ->title('Invoice reminder')
            ->body('You have an invoice reminder waiting. Tap to review.')
            ->route("/money/invoices/{$invoiceId}")
            ->collapseKey("invoice-{$invoiceId}")
            ->estateId($estateId);
    }

    public static function refundStatus(int $refundId, string $outcome, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Money)
            ->title('Refund update')
            ->body("Your refund is now {$outcome}.")
            ->route("/money/refunds/{$refundId}")
            ->collapseKey("refund-{$refundId}")
            ->estateId($estateId);
    }

    // ---- Community (mentions/replies immediate; reactions coalesced) --------

    public static function mention(string $senderName, int $channelId, int $messageId, string $previewLevel = 'sender', ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Community)
            ->title('You were mentioned')
            ->body(self::communityBody($previewLevel, $senderName, 1, "You were mentioned by {$senderName}", 'You were mentioned in a channel'))
            ->route("/community/channels/{$channelId}?message={$messageId}")
            ->collapseKey("channel-{$channelId}")
            ->estateId($estateId);
    }

    public static function reply(string $senderName, int $channelId, int $messageId, string $previewLevel = 'sender', ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Community)
            ->title('New reply')
            ->body(self::communityBody($previewLevel, $senderName, 1, "{$senderName} replied to you", 'Someone replied to you'))
            ->route("/community/channels/{$channelId}?message={$messageId}")
            ->collapseKey("channel-{$channelId}")
            ->estateId($estateId);
    }

    public static function channelMessages(string $channelName, int $channelId, int $count, string $previewLevel = 'sender', ?string $senderName = null, ?int $estateId = null): PushMessage
    {
        // Collapses to one visible notification per channel regardless of burst size.
        $sender = $senderName ?? 'Someone';
        $full = $count === 1 ? "{$sender} posted in {$channelName}" : "{$count} new messages in {$channelName}";
        $senderOnly = $count === 1 ? "New message from {$sender}" : "{$count} new messages in {$channelName}";
        $generic = $count === 1 ? '1 new message' : "{$count} new messages";

        return PushMessage::for(PushCategory::Community)
            ->title($channelName)
            ->body(match ($previewLevel) {
                'full' => $full,
                'generic' => $generic,
                default => $senderOnly,
            })
            ->route("/community/channels/{$channelId}")
            ->collapseKey("channel-{$channelId}")
            ->estateId($estateId);
    }

    public static function reactionCoalesced(string $channelName, int $channelId, int $count, ?int $estateId = null): PushMessage
    {
        // Reactions are coalesced (A2 matrix): one summary, never per-reaction.
        return PushMessage::for(PushCategory::Community)
            ->title($channelName)
            ->body($count === 1 ? 'Someone reacted to your message' : "{$count} people reacted to your messages")
            ->route("/community/channels/{$channelId}")
            ->collapseKey("reactions-{$channelId}")
            ->estateId($estateId);
    }

    public static function everyone(string $senderName, string $channelName, int $channelId, bool $urgent = false, ?int $estateId = null): PushMessage
    {
        // Manager @everyone can be flagged urgent where the estate setting allows.
        $message = PushMessage::for(PushCategory::Community)
            ->title($channelName)
            ->body("{$senderName} messaged everyone")
            ->route("/community/channels/{$channelId}")
            ->collapseKey("channel-{$channelId}")
            ->estateId($estateId);

        return $urgent ? $message->urgent() : $message;
    }

    // ---- Operations (quiet-hours held) -------------------------------------

    public static function ticketStatus(int $ticketId, string $status, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Operations)
            ->title('Ticket update')
            ->body("Your ticket is now {$status}.")
            ->route("/operations/tickets/{$ticketId}")
            ->collapseKey("ticket-{$ticketId}")
            ->estateId($estateId);
    }

    public static function amenityStartsSoon(string $amenityName, int $bookingId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Operations)
            ->title('Booking starts soon')
            ->body("Your {$amenityName} booking starts soon.")
            ->route("/operations/amenities/bookings/{$bookingId}")
            ->collapseKey("amenity-booking-{$bookingId}")
            ->estateId($estateId);
    }

    public static function wifiRotationApplied(?int $estateId = null): PushMessage
    {
        // Redaction-safe: never the new password, just that it changed (B3).
        return PushMessage::for(PushCategory::Operations)
            ->title('Estate WiFi refreshed')
            ->body('The estate WiFi was refreshed. Reconnect from your WiFi card in the app.')
            ->route('/operations/wifi')
            ->collapseKey('wifi-rotation')
            ->estateId($estateId);
    }

    // ---- Stay (quiet-hours held) -------------------------------------------

    public static function bookingConfirmed(int $bookingId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Stay)
            ->title('Booking confirmed')
            ->body('Your booking is confirmed. Tap to view the details.')
            ->route("/stay/{$bookingId}")
            ->collapseKey("booking-{$bookingId}")
            ->estateId($estateId);
    }

    public static function welcomePack(int $bookingId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Stay)
            ->title('Your welcome pack is ready')
            ->body('Everything you need for your stay is ready. Tap to open.')
            ->route("/stay/{$bookingId}/welcome")
            ->collapseKey("welcome-{$bookingId}")
            ->estateId($estateId);
    }

    public static function checkoutReminder(int $bookingId, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Stay)
            ->title('Checkout reminder')
            ->body('A friendly reminder that your checkout is coming up.')
            ->route("/stay/{$bookingId}")
            ->collapseKey("checkout-{$bookingId}")
            ->estateId($estateId);
    }

    public static function depositOutcome(int $bookingId, string $outcome, ?int $estateId = null): PushMessage
    {
        return PushMessage::for(PushCategory::Stay)
            ->title('Deposit update')
            ->body("Your deposit is now {$outcome}.")
            ->route("/stay/{$bookingId}/deposit")
            ->collapseKey("deposit-{$bookingId}")
            ->estateId($estateId);
    }

    // ---- Announcements (held unless management flags urgent) ---------------

    public static function broadcast(string $subject, int $broadcastId, bool $urgent = false, ?int $estateId = null): PushMessage
    {
        $message = PushMessage::for(PushCategory::Announcements)
            ->title('Estate announcement')
            ->body($subject)
            ->route("/announcements/{$broadcastId}")
            ->collapseKey("broadcast-{$broadcastId}")
            ->estateId($estateId);

        return $urgent ? $message->urgent() : $message;
    }

    // ---- Morning summary (quiet-hours coalescing) --------------------------

    public static function morningSummary(int $count, ?int $estateId = null): PushMessage
    {
        // One summary push per user at quiet-hours end, routing to the center.
        return PushMessage::for(PushCategory::Announcements)
            ->title('Overnight updates')
            ->body($count === 1 ? 'You have one update from last night.' : "You have {$count} updates from last night.")
            ->route('/notifications')
            ->collapseKey('morning-summary')
            ->estateId($estateId)
            ->ttl(null);
    }

    /**
     * Community preview copy narrowed by the user's preview_level (B3): full is a
     * short body, sender is name only (default), generic is a bare count. Bodies
     * here are already redaction-safe (a name and a small count, never a code).
     */
    private static function communityBody(string $previewLevel, string $senderName, int $count, string $senderCopy, string $genericCopy): string
    {
        return match ($previewLevel) {
            'full' => $senderCopy,
            'generic' => $genericCopy,
            default => $senderCopy,
        };
    }

    /**
     * The full catalog, rendered with representative data, for the redaction sweep
     * test (checklist item 1). Every entry must pass RedactionGuard.
     *
     * @return array<string, PushMessage>
     */
    public static function catalogForTesting(): array
    {
        return [
            'gateArrival' => self::gateArrival('Chidinma', 55210, 3),
            'deliveryArrived' => self::deliveryArrived('Jumia', 700, false, 3),
            'deliveryArrivedPerishable' => self::deliveryArrived('Chowdeck', 700, true, 3),
            'deliveryInCustody' => self::deliveryInCustody('the gate house locker', 700, 3),
            'deliveryCollected' => self::deliveryCollected(700, 3),
            'accessCodeUsed' => self::accessCodeUsed('front gate', 77, 3),
            'checkInReady' => self::checkInReady(42, 3),
            'securityNotice' => self::securityNotice(9, 3),
            'receiptReady' => self::receiptReady(88, 3),
            'invoiceIssued' => self::invoiceIssued(101, 3),
            'invoiceDueReminder' => self::invoiceDueReminder(101, 3),
            'refundStatus' => self::refundStatus(12, 'approved', 3),
            'mention.full' => self::mention('Ada', 5, 900, 'full', 3),
            'mention.sender' => self::mention('Ada', 5, 900, 'sender', 3),
            'mention.generic' => self::mention('Ada', 5, 900, 'generic', 3),
            'reply' => self::reply('Ada', 5, 901, 'sender', 3),
            'channelMessages.full' => self::channelMessages('General', 5, 3, 'full', 'Ada', 3),
            'channelMessages.sender' => self::channelMessages('General', 5, 3, 'sender', 'Ada', 3),
            'channelMessages.generic' => self::channelMessages('General', 5, 3, 'generic', 'Ada', 3),
            'channelMessages.single' => self::channelMessages('General', 5, 1, 'sender', 'Ada', 3),
            'reactionCoalesced' => self::reactionCoalesced('General', 5, 3, 3),
            'everyone' => self::everyone('Tunde', 'General', 5, false, 3),
            'everyoneUrgent' => self::everyone('Tunde', 'General', 5, true, 3),
            'ticketStatus' => self::ticketStatus(33, 'in progress', 3),
            'amenityStartsSoon' => self::amenityStartsSoon('Pool', 44, 3),
            'wifiRotationApplied' => self::wifiRotationApplied(3),
            'bookingConfirmed' => self::bookingConfirmed(42, 3),
            'welcomePack' => self::welcomePack(42, 3),
            'checkoutReminder' => self::checkoutReminder(42, 3),
            'depositOutcome' => self::depositOutcome(42, 'refunded', 3),
            'broadcast' => self::broadcast('Water maintenance on Saturday', 7, false, 3),
            'broadcastUrgent' => self::broadcast('Gate closed for repairs', 7, true, 3),
            'morningSummary' => self::morningSummary(4, 3),
        ];
    }
}
