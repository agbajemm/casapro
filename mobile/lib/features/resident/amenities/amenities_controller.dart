// Amenities providers plus the booking controller. Conflict handling lives here
// (amenities.md 3): a `409 conflict` on book becomes an honest "that slot is
// taken, pick another" message, never a dead end, and availability is refreshed
// so the resident sees an open slot to choose instead.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import 'amenities_repository.dart';
import 'amenity_models.dart';

final amenitiesRepositoryProvider = Provider<AmenitiesRepository>(
  (Ref ref) => AmenitiesRepository(ref.watch(apiClientProvider)),
);

final amenitiesListProvider = FutureProvider.autoDispose<List<Amenity>>((ref) {
  return ref.watch(amenitiesRepositoryProvider).amenities();
});

final availabilityProvider =
    FutureProvider.autoDispose.family<Availability, int>((ref, int amenityId) {
  return ref.watch(amenitiesRepositoryProvider).availability(amenityId);
});

final myReservationsProvider = FutureProvider.autoDispose<List<Reservation>>((ref) {
  return ref.watch(amenitiesRepositoryProvider).myReservations();
});

/// The outcome of a book attempt, so callers branch without string matching.
enum BookOutcome { idle, booking, confirmed, pendingPayment, conflict, error }

class BookingState {
  const BookingState({
    this.outcome = BookOutcome.idle,
    this.reservation,
    this.message,
  });

  final BookOutcome outcome;
  final Reservation? reservation;

  /// The clash / error copy to surface. Present on [BookOutcome.conflict] and
  /// [BookOutcome.error].
  final String? message;

  bool get hasConflict => outcome == BookOutcome.conflict;

  BookingState copyWith({BookOutcome? outcome, Reservation? reservation, String? message}) {
    return BookingState(
      outcome: outcome ?? this.outcome,
      reservation: reservation ?? this.reservation,
      message: message,
    );
  }
}

class AmenityBooking extends Notifier<BookingState> {
  AmenitiesRepository get _repo => ref.read(amenitiesRepositoryProvider);

  @override
  BookingState build() => const BookingState();

  /// Books [startsAt] for [amenityId]. On a 409 conflict, records the clash and
  /// refreshes availability so a fresh open slot is offered (never a dead end).
  Future<void> book(int amenityId, DateTime startsAt, {int partySize = 1}) async {
    state = const BookingState(outcome: BookOutcome.booking);
    try {
      final Reservation reservation = await _repo.book(amenityId, startsAt: startsAt, partySize: partySize);
      state = BookingState(
        outcome: reservation.isPendingPayment ? BookOutcome.pendingPayment : BookOutcome.confirmed,
        reservation: reservation,
      );
      ref.invalidate(myReservationsProvider);
      ref.invalidate(availabilityProvider(amenityId));
    } on ApiException catch (e) {
      if (e.code == ApiErrorCode.conflict) {
        state = BookingState(
          outcome: BookOutcome.conflict,
          message: e.message.isNotEmpty
              ? e.message
              : 'That slot was just taken. Pick another time below.',
        );
        // Refresh so the taken slot shows as full and open slots remain choosable.
        ref.invalidate(availabilityProvider(amenityId));
      } else {
        state = BookingState(outcome: BookOutcome.error, message: e.message);
      }
    }
  }

  void reset() => state = const BookingState();
}

final amenityBookingProvider =
    NotifierProvider<AmenityBooking, BookingState>(AmenityBooking.new);
