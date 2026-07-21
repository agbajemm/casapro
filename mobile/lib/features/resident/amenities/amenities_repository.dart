// Amenities repository (amenities.md 2). Tenant-scoped. Booking is IDEMPOTENT
// (Idempotency-Key attached). Capacity is enforced server-side under a lock, so a
// racing booking that loses gets a 409 conflict, which the UI surfaces as a
// clash with another slot to pick (never a dead end).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'amenity_models.dart';

class AmenitiesRepository {
  AmenitiesRepository(this._client);

  final ApiClient _client;

  Future<List<Amenity>> amenities() async {
    final ApiListResponse<Amenity> res =
        await _client.getList<Amenity>('/amenities', Amenity.fromJson);
    return res.data;
  }

  Future<Availability> availability(int amenityId, {DateTime? from, DateTime? to}) async {
    final ApiResponse<Availability> res = await _client.getObject<Availability>(
      '/amenities/$amenityId/availability',
      Availability.fromJson,
      query: <String, dynamic>{
        if (from != null) 'from': from.toUtc().toIso8601String(),
        if (to != null) 'to': to.toUtc().toIso8601String(),
      },
    );
    return res.data;
  }

  /// Book a slot (amenities.md 3). IDEMPOTENT. Throws [ApiException] with
  /// `conflict` on an overlap / full slot / quiet hours.
  Future<Reservation> book(int amenityId, {required DateTime startsAt, int partySize = 1}) async {
    final ApiResponse<Reservation> res = await _client.post<Reservation>(
      '/amenities/$amenityId/bookings',
      Reservation.fromJson,
      body: <String, dynamic>{
        'starts_at': startsAt.toUtc().toIso8601String(),
        'party_size': partySize,
      },
      idempotent: true,
    );
    return res.data;
  }

  Future<List<Reservation>> myReservations() async {
    final ApiListResponse<Reservation> res =
        await _client.getList<Reservation>('/me/reservations', Reservation.fromJson);
    return res.data;
  }

  Future<Reservation> cancel(int reservationId, {String? reason}) async {
    final ApiResponse<Reservation> res = await _client.post<Reservation>(
      '/reservations/$reservationId/cancel',
      Reservation.fromJson,
      body: <String, dynamic>{'reason': ?reason},
    );
    return res.data;
  }

  Future<Reservation> checkIn(int reservationId, {required String qrToken}) async {
    final ApiResponse<Reservation> res = await _client.post<Reservation>(
      '/reservations/$reservationId/check-in',
      Reservation.fromJson,
      body: <String, dynamic>{'qr_token': qrToken},
    );
    return res.data;
  }
}
