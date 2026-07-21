// Amenity booking conflict-handling tests (F2 DoD, amenities.md 3): a 409
// conflict becomes an honest clash message (never a dead end), and a successful
// booking reports confirmed.
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/features/resident/amenities/amenities_controller.dart';
import 'package:casapro_app/features/resident/amenities/amenities_repository.dart';
import 'package:casapro_app/features/resident/amenities/amenity_models.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeAmenitiesRepo implements AmenitiesRepository {
  _FakeAmenitiesRepo({this.throwConflict = false});

  final bool throwConflict;

  @override
  Future<List<Amenity>> amenities() async => const <Amenity>[];

  @override
  Future<Availability> availability(int amenityId, {DateTime? from, DateTime? to}) async =>
      Availability(amenityId: amenityId);

  @override
  Future<Reservation> book(int amenityId, {required DateTime startsAt, int partySize = 1}) async {
    if (throwConflict) {
      throw const ApiException(
        code: ApiErrorCode.conflict,
        message: 'That slot is fully booked. Pick another time.',
      );
    }
    return Reservation(id: 7788, amenityId: amenityId, status: 'confirmed', startsAt: startsAt);
  }

  @override
  Future<List<Reservation>> myReservations() async => const <Reservation>[];

  @override
  Future<Reservation> cancel(int reservationId, {String? reason}) async =>
      Reservation(id: reservationId, amenityId: 1, status: 'cancelled');

  @override
  Future<Reservation> checkIn(int reservationId, {required String qrToken}) async =>
      Reservation(id: reservationId, amenityId: 1, status: 'checked_in');
}

void main() {
  test('a 409 conflict surfaces an honest clash message, not a dead end', () async {
    final ProviderContainer container = ProviderContainer(
      overrides: [
        amenitiesRepositoryProvider.overrideWithValue(_FakeAmenitiesRepo(throwConflict: true)),
      ],
    );
    addTearDown(container.dispose);

    await container.read(amenityBookingProvider.notifier).book(21, DateTime.utc(2026, 7, 21, 8));

    final BookingState state = container.read(amenityBookingProvider);
    expect(state.hasConflict, isTrue);
    expect(state.outcome, BookOutcome.conflict);
    expect(state.message, contains('fully booked'));
  });

  test('a successful booking reports confirmed', () async {
    final ProviderContainer container = ProviderContainer(
      overrides: [
        amenitiesRepositoryProvider.overrideWithValue(_FakeAmenitiesRepo()),
      ],
    );
    addTearDown(container.dispose);

    await container.read(amenityBookingProvider.notifier).book(21, DateTime.utc(2026, 7, 21, 8));

    final BookingState state = container.read(amenityBookingProvider);
    expect(state.outcome, BookOutcome.confirmed);
    expect(state.reservation?.id, 7788);
  });
}
