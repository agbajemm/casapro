// Saved-vendor and occupancy-picker DTOs (deliveries.md 2.1 saved vendors;
// identity.md household members feed the "hand to named household member" list).
// Tolerant, hand-written, no build_runner.
import '../../../api/models/json.dart';
import 'delivery_models.dart';

/// A resident's recurring vendor (deliveries.md `/me/saved-vendors`,
/// `{label, default_preference}`).
class SavedVendor {
  const SavedVendor({
    required this.id,
    required this.label,
    this.defaultPreference = DropPreference.callMe,
  });

  final int id;
  final String label;
  final DropPreference defaultPreference;

  factory SavedVendor.fromJson(Map<String, dynamic> json) => SavedVendor(
        id: asInt(json['id']),
        label: asString(json['label']),
        defaultPreference:
            dropPreferenceFrom(asString(json['default_preference'], fallback: 'call_me')),
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        'label': label,
        'default_preference': dropPreferenceWire(defaultPreference),
      };
}

/// One of the resident's own active occupancies (from `GET /me/occupancies`,
/// NO-TENANT). Used to learn the unit id/label a delivery is expected on and the
/// primary occupancy id whose household members can receive a parcel.
class ResidentOccupancy {
  const ResidentOccupancy({
    required this.id,
    required this.status,
    this.unitId,
    this.unitLabel,
    this.estateId,
    this.role,
  });

  final int id;
  final String status;
  final int? unitId;
  final String? unitLabel;
  final int? estateId;
  final String? role;

  bool get isActive => status.toLowerCase() == 'active';

  factory ResidentOccupancy.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> unit = asMap(json['unit']);
    return ResidentOccupancy(
      id: asInt(json['id']),
      status: asString(json['status'], fallback: 'active'),
      unitId: asIntOrNull(json['unit_id']) ?? asIntOrNull(unit['id']),
      unitLabel: (json['unit_label'] as String?) ?? (unit['label'] as String?),
      estateId: asIntOrNull(json['estate_id']),
      role: json['role'] as String?,
    );
  }
}

/// A household member or domestic-staff occupant who can be named as the
/// handover receiver (identity.md 3.6: `{id, role, name, status}`, where `id` is
/// the occupancy id passed as `named_occupancy_id`).
class HouseholdMember {
  const HouseholdMember({
    required this.occupancyId,
    required this.name,
    this.role,
    this.status = 'active',
  });

  final int occupancyId;
  final String name;
  final String? role;
  final String status;

  bool get isActive => status.toLowerCase() == 'active';

  String get roleLabel {
    switch (role) {
      case 'domestic_staff':
        return 'Domestic staff';
      case 'household_member':
        return 'Household member';
      default:
        return role == null ? 'Household' : role!.replaceAll('_', ' ');
    }
  }

  factory HouseholdMember.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> user = asMap(json['user']);
    final Object? rawName = json['name'] ?? user['name'];
    return HouseholdMember(
      occupancyId: asInt(json['id'] ?? json['occupancy_id']),
      name: asString(rawName, fallback: 'Household member'),
      role: json['role'] as String?,
      status: asString(json['status'], fallback: 'active'),
    );
  }
}
