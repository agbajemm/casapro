// Availability calendar + book. Booking is a confirmation step (it may move
// money). A 409 conflict surfaces as a clash banner with the slot list refreshed
// so the resident picks another open slot, never a dead end (amenities.md 3).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/confirm_sheet.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'amenities_controller.dart';
import 'amenity_models.dart';

class AvailabilityScreen extends ConsumerWidget {
  const AvailabilityScreen({required this.amenity, super.key});

  final Amenity amenity;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final AsyncValue<Availability> availability = ref.watch(availabilityProvider(amenity.id));
    final BookingState booking = ref.watch(amenityBookingProvider);

    ref.listen<BookingState>(amenityBookingProvider, (BookingState? prev, BookingState next) {
      if (next.outcome == BookOutcome.confirmed) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Booked. See it under My reservations.')),
        );
      } else if (next.outcome == BookOutcome.pendingPayment) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Reserved. Complete payment to confirm your slot.')),
        );
      }
    });

    return ResidentPage(
      title: amenity.name,
      body: Column(
        children: <Widget>[
          if (booking.hasConflict)
            _ConflictBanner(message: booking.message ?? 'That slot is taken. Pick another below.'),
          Expanded(
            child: availability.when(
              loading: () => const ResidentListSkeleton(height: 56, count: 6),
              error: (Object e, _) => ResidentErrorState(
                code: e is ApiException ? e.code : ApiErrorCode.unknown,
                onRetry: () => ref.invalidate(availabilityProvider(amenity.id)),
              ),
              data: (Availability data) => _slots(context, ref, data, booking),
            ),
          ),
        ],
      ),
    );
  }

  Widget _slots(BuildContext context, WidgetRef ref, Availability data, BookingState booking) {
    final CasaColors colors = CasaTheme.of(context).colors;
    if (data.slots.isEmpty) {
      return const ResidentMessageState(
        icon: Icons.event_busy,
        title: 'No slots right now',
        message: 'There are no open slots in this window. Check back a little later.',
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(CasaSpace.lg),
      itemCount: data.slots.length,
      separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.sm),
      itemBuilder: (BuildContext context, int index) {
        final AvailabilitySlot slot = data.slots[index];
        return _SlotRow(
          slot: slot,
          busy: booking.outcome == BookOutcome.booking,
          onBook: slot.isBookable ? () => _book(context, ref, slot) : null,
          colors: colors,
        );
      },
    );
  }

  Future<void> _book(BuildContext context, WidgetRef ref, AvailabilitySlot slot) async {
    final String window = '${formatLocalDate(slot.startsAt)}, ${formatLocalTime(slot.startsAt)}';
    final bool ok = await showConfirmSheet(
      context,
      title: 'Book ${amenity.name}',
      message: amenity.isPaid
          ? 'Reserve $window. A paid booking opens a secure checkout to confirm.'
          : 'Reserve $window.',
      confirmLabel: 'Book slot',
    );
    if (!ok) return;
    await ref.read(amenityBookingProvider.notifier).book(amenity.id, slot.startsAt);
  }
}

class _ConflictBanner extends StatelessWidget {
  const _ConflictBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.md, CasaSpace.lg, 0),
      child: GlassPanel(
        tier: GlassTier.tier1,
        child: Row(
          children: <Widget>[
            const Icon(Icons.info_outline, color: CasaPalette.amber, size: 20),
            const SizedBox(width: CasaSpace.sm),
            Expanded(
              child: Text(
                message,
                style: const TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.bodySmall),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SlotRow extends StatelessWidget {
  const _SlotRow({required this.slot, required this.busy, required this.onBook, required this.colors});

  final AvailabilitySlot slot;
  final bool busy;
  final VoidCallback? onBook;
  final CasaColors colors;

  @override
  Widget build(BuildContext context) {
    final String time = '${formatLocalTime(slot.startsAt)} - ${formatLocalTime(slot.endsAt)}';
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(time, style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                Text(
                  formatLocalDate(slot.startsAt),
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ],
            ),
          ),
          _trailing(),
        ],
      ),
    );
  }

  Widget _trailing() {
    if (slot.isBookable) {
      return CasaButton(
        label: 'Book',
        variant: CasaButtonVariant.ghost,
        expand: false,
        onPressed: busy ? null : onBook,
      );
    }
    switch (slot.state.toLowerCase()) {
      case 'full':
        return const StatusChip(status: CasaStatus.neutral, label: 'Full');
      case 'quiet_hours':
        return const StatusChip(status: CasaStatus.caution, label: 'Quiet hours');
      default:
        return const StatusChip(status: CasaStatus.neutral, label: 'Closed');
    }
  }
}
