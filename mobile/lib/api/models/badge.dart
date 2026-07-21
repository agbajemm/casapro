// Badge DTO (badge.md 3.1 GET /me/badge). Carries the offline caching contract
// fields (badge.md Section 5) and round-trips to JSON for the Hive cache.
import 'json.dart';

class BadgeUnit {
  const BadgeUnit({required this.id, required this.label, this.block, this.floor});

  final int id;
  final String label;
  final String? block;
  final int? floor;

  factory BadgeUnit.fromJson(Map<String, dynamic> json) => BadgeUnit(
        id: asInt(json['id']),
        label: asString(json['label']),
        block: json['block'] as String?,
        floor: asIntOrNull(json['floor']),
      );

  Map<String, dynamic> toJson() => <String, dynamic>{
        'id': id,
        'label': label,
        'block': block,
        'floor': floor,
      };
}

class BadgeEstate {
  const BadgeEstate({required this.id, required this.name, this.sealUrl});

  final int id;
  final String name;
  final String? sealUrl;

  factory BadgeEstate.fromJson(Map<String, dynamic> json) => BadgeEstate(
        id: asInt(json['id']),
        name: asString(json['name']),
        sealUrl: json['seal_url'] as String?,
      );

  Map<String, dynamic> toJson() => <String, dynamic>{'id': id, 'name': name, 'seal_url': sealUrl};
}

class BadgeData {
  const BadgeData({
    required this.badgeId,
    required this.occupancyId,
    required this.name,
    required this.firstName,
    required this.role,
    required this.status,
    required this.token,
    this.photoUrl,
    this.verifyUrl,
    this.unit,
    this.estate,
    this.tokenRotatesAt,
    this.issuedAt,
    this.generatedAt,
    this.ttlSeconds = 86400,
    this.liveness = false,
    this.brightnessBoost = false,
  });

  final int badgeId;
  final int occupancyId;
  final String name;
  final String firstName;
  final String role;

  /// ACTIVE / REVOKED / INVALID.
  final String status;

  /// The HMAC token encoded into the QR (badge.md field notes).
  final String token;
  final String? photoUrl;
  final String? verifyUrl;
  final BadgeUnit? unit;
  final BadgeEstate? estate;
  final DateTime? tokenRotatesAt;
  final DateTime? issuedAt;

  /// freshness.generated_at: the authoritative "last valid as of" stamp.
  final DateTime? generatedAt;

  /// freshness.ttl_seconds: how long a cached badge may claim freshness.
  final int ttlSeconds;

  /// display.liveness: run the shimmer loop (suppressed when stale, per
  /// [isStaleAt]).
  final bool liveness;

  /// display.brightness_boost.
  final bool brightnessBoost;

  bool get isActive => status.toUpperCase() == 'ACTIVE';

  /// True once now is past generated_at + ttl (badge.md Section 5 staleness).
  bool isStaleAt(DateTime now) {
    final DateTime? g = generatedAt;
    if (g == null) return true;
    return now.toUtc().isAfter(g.add(Duration(seconds: ttlSeconds)));
  }

  factory BadgeData.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> freshness = asMap(json['freshness']);
    final Map<String, dynamic> display = asMap(json['display']);
    return BadgeData(
      badgeId: asInt(json['badge_id']),
      occupancyId: asInt(json['occupancy_id']),
      name: asString(json['name']),
      firstName: asString(json['first_name']),
      role: asString(json['role']),
      status: asString(json['status'], fallback: 'ACTIVE'),
      token: asString(json['token']),
      photoUrl: json['photo_url'] as String?,
      verifyUrl: json['verify_url'] as String?,
      unit: json['unit'] is Map ? BadgeUnit.fromJson(asMap(json['unit'])) : null,
      estate: json['estate'] is Map ? BadgeEstate.fromJson(asMap(json['estate'])) : null,
      tokenRotatesAt: asDateTime(json['token_rotates_at']),
      issuedAt: asDateTime(json['issued_at']),
      generatedAt: asDateTime(freshness['generated_at']),
      ttlSeconds: asInt(freshness['ttl_seconds'], fallback: 86400),
      liveness: asBool(display['liveness']),
      brightnessBoost: asBool(display['brightness_boost']),
    );
  }

  /// Round-trips only the cacheable fields (badge.md Section 5).
  Map<String, dynamic> toJson() => <String, dynamic>{
        'badge_id': badgeId,
        'occupancy_id': occupancyId,
        'name': name,
        'first_name': firstName,
        'role': role,
        'status': status,
        'token': token,
        'photo_url': photoUrl,
        'verify_url': verifyUrl,
        'unit': unit?.toJson(),
        'estate': estate?.toJson(),
        'token_rotates_at': tokenRotatesAt?.toIso8601String(),
        'issued_at': issuedAt?.toIso8601String(),
        'freshness': <String, dynamic>{
          'generated_at': generatedAt?.toIso8601String(),
          'ttl_seconds': ttlSeconds,
        },
        // liveness/brightness are display hints, cached for fidelity; the client
        // still suppresses liveness when stale regardless of this flag.
        'display': <String, dynamic>{'liveness': liveness, 'brightness_boost': brightnessBoost},
      };
}
