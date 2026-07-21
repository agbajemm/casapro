// Occupancy DTO (core.md 2.3 GET /me/occupancies). Used to learn when an
// occupancy has closed so a cached badge for it can be purged (badge.md 5).
import 'json.dart';

class Occupancy {
  const Occupancy({
    required this.id,
    required this.estateId,
    required this.status,
    this.unitLabel,
    this.role,
    this.closedAt,
  });

  final int id;
  final int estateId;

  /// active / closed.
  final String status;
  final String? unitLabel;
  final String? role;
  final DateTime? closedAt;

  bool get isActive => status.toLowerCase() == 'active';
  bool get isClosed => status.toLowerCase() == 'closed';

  factory Occupancy.fromJson(Map<String, dynamic> json) => Occupancy(
        id: asInt(json['id']),
        estateId: asInt(json['estate_id']),
        status: asString(json['status'], fallback: 'active'),
        unitLabel: json['unit_label'] as String? ?? (asMap(json['unit'])['label'] as String?),
        role: json['role'] as String?,
        closedAt: asDateTime(json['closed_at']),
      );
}
