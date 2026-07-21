// Amenity + availability + reservation DTOs (amenities.md 3). Money is kobo.
import '../../../api/models/json.dart';

class Amenity {
  const Amenity({
    required this.id,
    required this.name,
    this.category,
    this.feeKobo = 0,
    this.slotLengthMinutes,
  });

  final int id;
  final String name;
  final String? category;
  final int feeKobo;
  final int? slotLengthMinutes;

  bool get isPaid => feeKobo > 0;

  factory Amenity.fromJson(Map<String, dynamic> json) => Amenity(
        id: asInt(json['id']),
        name: asString(json['name']),
        category: json['category'] as String?,
        feeKobo: asInt(json['fee'] ?? asMap(json['rules'])['fee']),
        slotLengthMinutes: asIntOrNull(json['slot_length_minutes'] ?? asMap(json['rules'])['slot_length_minutes']),
      );
}

/// A slot state (amenities.md 3): open / full / quiet_hours / closed.
class AvailabilitySlot {
  const AvailabilitySlot({
    required this.startsAt,
    required this.endsAt,
    required this.state,
    this.capacity = 0,
    this.booked = 0,
  });

  final DateTime startsAt;
  final DateTime endsAt;
  final String state;
  final int capacity;
  final int booked;

  bool get isBookable => state.toLowerCase() == 'open' && booked < capacity;

  factory AvailabilitySlot.fromJson(Map<String, dynamic> json) => AvailabilitySlot(
        startsAt: asDateTime(json['starts_at']) ?? DateTime.now().toUtc(),
        endsAt: asDateTime(json['ends_at']) ?? DateTime.now().toUtc(),
        state: asString(json['state'], fallback: 'open'),
        capacity: asInt(json['capacity']),
        booked: asInt(json['booked']),
      );
}

class Availability {
  const Availability({required this.amenityId, this.slots = const <AvailabilitySlot>[]});

  final int amenityId;
  final List<AvailabilitySlot> slots;

  factory Availability.fromJson(Map<String, dynamic> json) => Availability(
        amenityId: asInt(json['amenity_id']),
        slots: <AvailabilitySlot>[
          for (final Map<String, dynamic> m in asMapList(json['slots'])) AvailabilitySlot.fromJson(m),
        ],
      );
}

class Reservation {
  const Reservation({
    required this.id,
    required this.amenityId,
    required this.status,
    this.amenityName,
    this.startsAt,
    this.endsAt,
    this.qrToken,
    this.paymentAuthorizationUrl,
  });

  final int id;
  final int amenityId;

  /// confirmed / pending_payment / cancelled / checked_in.
  final String status;
  final String? amenityName;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final String? qrToken;
  final String? paymentAuthorizationUrl;

  bool get isConfirmed => status.toLowerCase() == 'confirmed';
  bool get isPendingPayment => status.toLowerCase() == 'pending_payment';
  bool get isCancelled => status.toLowerCase() == 'cancelled';

  factory Reservation.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> payment = asMap(json['payment']);
    return Reservation(
      id: asInt(json['id']),
      amenityId: asInt(json['amenity_id']),
      status: asString(json['status'], fallback: 'confirmed'),
      amenityName: json['amenity_name'] as String? ?? asMap(json['amenity'])['name'] as String?,
      startsAt: asDateTime(json['starts_at']),
      endsAt: asDateTime(json['ends_at']),
      qrToken: json['qr_token'] as String?,
      paymentAuthorizationUrl: payment['authorization_url'] as String?,
    );
  }
}
