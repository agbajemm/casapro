// My reservations: the resident's own bookings, with a QR to check in at the
// amenity and a cancel action (with a confirmation step).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/confirm_sheet.dart';
import '../common/formatting.dart';
import '../common/qr_view.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'amenities_controller.dart';
import 'amenity_models.dart';

class ReservationsScreen extends ConsumerWidget {
  const ReservationsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final AsyncValue<List<Reservation>> reservations = ref.watch(myReservationsProvider);
    return ResidentPage(
      title: 'My reservations',
      body: reservations.when(
        loading: () => const ResidentListSkeleton(),
        error: (Object e, _) => ResidentErrorState(
          code: e is ApiException ? e.code : ApiErrorCode.unknown,
          onRetry: () => ref.invalidate(myReservationsProvider),
        ),
        data: (List<Reservation> list) {
          if (list.isEmpty) {
            return const ResidentMessageState(
              icon: Icons.event_available,
              title: 'No reservations',
              message: 'Book an amenity and your reservations, with a check-in QR, appear here.',
            );
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(myReservationsProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(CasaSpace.lg),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: CasaSpace.md),
              itemBuilder: (BuildContext context, int index) => _ReservationCard(reservation: list[index]),
            ),
          );
        },
      ),
    );
  }
}

class _ReservationCard extends ConsumerWidget {
  const _ReservationCard({required this.reservation});

  final Reservation reservation;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;

    Future<void> cancel() async {
      final bool ok = await showConfirmSheet(
        context,
        title: 'Cancel this booking',
        message: 'This frees the slot for others. Any refund follows the amenity rule.',
        confirmLabel: 'Cancel booking',
        confirmVariant: CasaButtonVariant.destructive,
      );
      if (!ok) return;
      try {
        await ref.read(amenitiesRepositoryProvider).cancel(reservation.id, reason: 'Change of plans');
        ref.invalidate(myReservationsProvider);
      } on ApiException catch (e) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
        }
      }
    }

    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Expanded(
                child: Text(
                  reservation.amenityName ?? 'Reservation #${reservation.id}',
                  style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
                ),
              ),
              _statusChip(reservation),
            ],
          ),
          if (reservation.startsAt != null) ...<Widget>[
            const SizedBox(height: 4),
            Text(
              '${formatLocalDate(reservation.startsAt)}, ${formatLocalTime(reservation.startsAt)}',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
          if (reservation.isConfirmed && reservation.qrToken != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Center(child: QrView(payload: reservation.qrToken!, size: 150, caption: 'Show at the amenity to check in')),
          ],
          if (!reservation.isCancelled) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            CasaButton(
              label: 'Cancel booking',
              variant: CasaButtonVariant.ghost,
              expand: false,
              onPressed: cancel,
            ),
          ],
        ],
      ),
    );
  }

  Widget _statusChip(Reservation r) {
    if (r.isConfirmed) return const StatusChip(status: CasaStatus.positive, label: 'Confirmed');
    if (r.isPendingPayment) return const StatusChip(status: CasaStatus.caution, label: 'Pay to confirm');
    if (r.isCancelled) return const StatusChip(status: CasaStatus.neutral, label: 'Cancelled');
    return StatusChip(status: CasaStatus.info, label: r.status);
  }
}
