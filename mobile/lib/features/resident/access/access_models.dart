// Access-code DTOs (access.md 3.1). B3 owns the server model; F2 hand-writes a
// tolerant client DTO (no build_runner) matching the envelope `data` node. The
// map form round-trips through the F1 OfflineCache access-code slot (secure
// storage, credentials, timestamped, wiped on logout).
import '../../../api/models/json.dart';

/// The kind of code minted (access.md 3.1).
enum AccessCodeType { single, multi, recurring, unknown }

AccessCodeType _typeFrom(String raw) {
  switch (raw) {
    case 'single':
      return AccessCodeType.single;
    case 'multi':
      return AccessCodeType.multi;
    case 'recurring':
      return AccessCodeType.recurring;
    default:
      return AccessCodeType.unknown;
  }
}

String accessTypeWire(AccessCodeType t) {
  switch (t) {
    case AccessCodeType.single:
      return 'single';
    case AccessCodeType.multi:
      return 'multi';
    case AccessCodeType.recurring:
      return 'recurring';
    case AccessCodeType.unknown:
      return 'single';
  }
}

String accessTypeLabel(AccessCodeType t) {
  switch (t) {
    case AccessCodeType.single:
      return 'Single use';
    case AccessCodeType.multi:
      return 'Multiple uses';
    case AccessCodeType.recurring:
      return 'Recurring';
    case AccessCodeType.unknown:
      return 'Code';
  }
}

class AccessWindow {
  const AccessWindow({this.startsAt, this.endsAt});

  final DateTime? startsAt;
  final DateTime? endsAt;

  factory AccessWindow.fromJson(Map<String, dynamic> json) => AccessWindow(
        startsAt: asDateTime(json['starts_at']),
        endsAt: asDateTime(json['ends_at']),
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'starts_at': startsAt?.toIso8601String(),
        'ends_at': endsAt?.toIso8601String(),
      };
}

class AccessCode {
  const AccessCode({
    required this.id,
    required this.code,
    required this.type,
    required this.status,
    this.qrToken,
    this.purpose,
    this.uses = 0,
    this.maxUses,
    this.unitLabel,
    this.visitorName,
    this.window,
  });

  final int id;

  /// The 6-digit code the guest presents (or a resident reads out).
  final String code;
  final AccessCodeType type;

  /// active / revoked / expired.
  final String status;
  final String? qrToken;
  final String? purpose;
  final int uses;
  final int? maxUses;
  final String? unitLabel;
  final String? visitorName;
  final AccessWindow? window;

  bool get isActive => status.toLowerCase() == 'active';

  factory AccessCode.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> unit = asMap(json['unit']);
    final Map<String, dynamic> visitor = asMap(json['visitor']);
    return AccessCode(
      id: asInt(json['id']),
      code: asString(json['code']),
      type: _typeFrom(asString(json['type'], fallback: 'single')),
      status: asString(json['status'], fallback: 'active'),
      qrToken: json['qr_token'] as String?,
      purpose: json['purpose'] as String?,
      uses: asInt(json['uses']),
      maxUses: asIntOrNull(json['max_uses']),
      unitLabel: unit['label'] as String?,
      visitorName: visitor['name'] as String?,
      window: json['window'] is Map ? AccessWindow.fromJson(asMap(json['window'])) : null,
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        'code': code,
        'type': accessTypeWire(type),
        'status': status,
        'qr_token': qrToken,
        'purpose': purpose,
        'uses': uses,
        'max_uses': maxUses,
        'unit': <String, dynamic>{'label': unitLabel},
        'visitor': <String, dynamic>{'name': visitorName},
        'window': window?.toJson(),
      };
}
