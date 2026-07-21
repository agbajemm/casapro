// Stayer session DTOs (shortlet.md `/stay/*`). Hand-written, tolerant `fromJson`
// in the F1 DTO style. These mirror `GET /stay/{booking}` and its welcome-pack
// provisioning block (shortlet.md Section 3), plus the house-rules payloads.
//
// Security posture baked in here (SECURITY.md F-mobile 10): no plaintext WiFi
// password is a field on the base card. The card carries only the reveal token
// and the QR with the empty `P:` placeholder until an in-memory reveal replaces
// it for the display session; a revealed password is never round-tripped to a
// cache (see StayController).
import '../../../api/models/json.dart';

/// The lifecycle status of a booking as the stayer session sees it.
enum StayStatus {
  /// Booked, not yet checked in: identity + house rules are the pre-stay steps.
  confirmed,

  /// Checked in: the welcome pack (badge, gate code, WiFi, rules) is live.
  checkedIn,

  /// Checked out: the end-of-stay screen; every credential is expired.
  checkedOut,

  /// Cancelled before check-in.
  cancelled,

  /// Anything the client does not recognise (rendered as a neutral state).
  unknown;

  static StayStatus fromWire(String? wire) {
    switch (wire) {
      case 'confirmed':
        return StayStatus.confirmed;
      case 'checked_in':
        return StayStatus.checkedIn;
      case 'checked_out':
      case 'checkout':
        return StayStatus.checkedOut;
      case 'cancelled':
      case 'canceled':
        return StayStatus.cancelled;
      default:
        return StayStatus.unknown;
    }
  }
}

/// The full stayer session view: `GET /stay/{booking}`.
class StaySession {
  const StaySession({
    required this.bookingId,
    required this.status,
    this.checkIn,
    this.checkOut,
    this.verificationState = 'not_started',
    this.identityStep,
    this.houseRulesStep,
    this.provisioning,
  });

  final int bookingId;
  final StayStatus status;

  /// Booking window dates (date-only in the contract; parsed tolerantly).
  final DateTime? checkIn;
  final DateTime? checkOut;

  /// not_started | pending | verified | rejected.
  final String verificationState;

  /// steps.identity / steps.house_rules: `required` | `done` | null.
  final String? identityStep;
  final String? houseRulesStep;

  /// Present once checked in; null before check-in.
  final StayProvisioning? provisioning;

  bool get isCheckedIn => status == StayStatus.checkedIn && provisioning != null;
  bool get isCheckedOut => status == StayStatus.checkedOut;
  bool get houseRulesAccepted => (houseRulesStep ?? '').toLowerCase() == 'done';

  factory StaySession.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic> steps = asMap(json['steps']);
    final Object? prov = json['provisioning'];
    return StaySession(
      bookingId: asInt(json['booking_id']),
      status: StayStatus.fromWire(json['status'] as String?),
      checkIn: asDateTime(json['check_in']) ?? _asDateOnly(json['check_in']),
      checkOut: asDateTime(json['check_out']) ?? _asDateOnly(json['check_out']),
      verificationState: asString(json['verification_state'], fallback: 'not_started'),
      identityStep: steps['identity'] as String?,
      houseRulesStep: steps['house_rules'] as String?,
      provisioning: prov is Map ? StayProvisioning.fromJson(asMap(prov)) : null,
    );
  }
}

/// The provisioned stack the stayer renders (shortlet.md check-in response).
class StayProvisioning {
  const StayProvisioning({this.badge, this.gateCode, this.wifiCard, this.welcomePack});

  final StayBadge? badge;
  final StayGateCode? gateCode;
  final StayWifiCard? wifiCard;
  final WelcomePack? welcomePack;

  factory StayProvisioning.fromJson(Map<String, dynamic> json) => StayProvisioning(
        badge: json['badge'] is Map ? StayBadge.fromJson(asMap(json['badge'])) : null,
        gateCode: json['gate_code'] is Map ? StayGateCode.fromJson(asMap(json['gate_code'])) : null,
        wifiCard: json['wifi_card'] is Map ? StayWifiCard.fromJson(asMap(json['wifi_card'])) : null,
        welcomePack:
            json['welcome_pack'] is Map ? WelcomePack.fromJson(asMap(json['welcome_pack'])) : null,
      );
}

/// The STAYER badge subset the welcome pack carries.
class StayBadge {
  const StayBadge({
    required this.type,
    required this.name,
    this.token,
    this.unitLabel,
    this.estate,
    this.verifyUrl,
    this.expiresAt,
  });

  final String type; // "STAYER"
  final String name;
  final String? token;
  final String? unitLabel;
  final String? estate;
  final String? verifyUrl;
  final DateTime? expiresAt;

  factory StayBadge.fromJson(Map<String, dynamic> json) => StayBadge(
        type: asString(json['type'], fallback: 'STAYER'),
        name: asString(json['name']),
        token: json['token'] as String?,
        unitLabel: json['unit_label'] as String?,
        estate: json['estate'] as String?,
        verifyUrl: json['verify_url'] as String?,
        expiresAt: asDateTime(json['expires_at']),
      );
}

/// The time-boxed gate code. `code` is plaintext in the stayer's own session
/// only (shortlet.md reveal boundary); the client never re-sends it anywhere.
class StayGateCode {
  const StayGateCode({
    required this.code,
    this.qrToken,
    this.windowStart,
    this.windowEnd,
    this.maxUses,
  });

  final String code;
  final String? qrToken;
  final DateTime? windowStart;
  final DateTime? windowEnd;
  final int? maxUses;

  factory StayGateCode.fromJson(Map<String, dynamic> json) => StayGateCode(
        code: asString(json['code']),
        qrToken: json['qr_token'] as String?,
        windowStart: asDateTime(json['window_start']),
        windowEnd: asDateTime(json['window_end']),
        maxUses: asIntOrNull(json['max_uses']),
      );
}

/// The booking WiFi card. Never carries a plaintext password: the base `wifiQr`
/// has an empty `P:` (or a `REVEAL` placeholder) until an in-memory reveal.
class StayWifiCard {
  const StayWifiCard({
    required this.ssid,
    required this.wifiQr,
    this.securityType = 'WPA',
    this.revealToken,
    this.credentialId,
    this.expiresAt,
    this.status = 'active',
  });

  final String ssid;

  /// `WIFI:T:{type};S:{ssid};P:;;` (empty or REVEAL placeholder on the base card).
  final String wifiQr;
  final String securityType;
  final String? revealToken;
  final int? credentialId;
  final DateTime? expiresAt;

  /// active | expired (stayer card at checkout, wifi.md Section 4).
  final String status;

  bool get isExpired => status.toLowerCase() == 'expired';

  factory StayWifiCard.fromJson(Map<String, dynamic> json) => StayWifiCard(
        ssid: asString(json['ssid']),
        wifiQr: asString(json['wifi_qr']),
        securityType: asString(json['security_type'], fallback: 'WPA'),
        revealToken: json['reveal_token'] as String?,
        credentialId: asIntOrNull(json['credential_id']),
        expiresAt: asDateTime(json['expires_at']),
        status: asString(json['status'], fallback: 'active'),
      );
}

/// The revealed WiFi secret. Held in memory for the display session only,
/// never persisted (SECURITY.md F-mobile 10).
class WifiReveal {
  const WifiReveal({required this.password, required this.wifiQrFull, this.ssid});

  final String password;
  final String wifiQrFull;
  final String? ssid;

  factory WifiReveal.fromJson(Map<String, dynamic> json) => WifiReveal(
        password: asString(json['password']),
        wifiQrFull: asString(json['wifi_qr_full']),
        ssid: json['ssid'] as String?,
      );
}

/// The non-credential welcome content.
class WelcomePack {
  const WelcomePack({
    this.checkinInstructionsHtml,
    this.supportPhone,
    this.houseRulesAckRequired = false,
    this.amenities = const <String>[],
  });

  final String? checkinInstructionsHtml;
  final String? supportPhone;
  final bool houseRulesAckRequired;
  final List<String> amenities;

  factory WelcomePack.fromJson(Map<String, dynamic> json) {
    final Object? a = json['amenities'];
    return WelcomePack(
      checkinInstructionsHtml: json['checkin_instructions_html'] as String?,
      supportPhone: json['support_phone'] as String?,
      houseRulesAckRequired: asBool(json['house_rules_ack_required']),
      amenities: a is List ? <String>[for (final Object? e in a) asString(e)] : const <String>[],
    );
  }
}

/// The rendered digital house rules (`GET /stay/{booking}/house-rules`).
class HouseRules {
  const HouseRules({required this.version, this.html, this.text, this.accepted = false});

  final int version;
  final String? html;
  final String? text;
  final bool accepted;

  /// The plain-text body if the server sent one, else a stripped-tag fallback of
  /// the HTML (rendered as text, never as executable markup, SECURITY.md 19).
  String get bodyText {
    if (text != null && text!.trim().isNotEmpty) return text!;
    final String? h = html;
    if (h == null) return '';
    return h.replaceAll(RegExp(r'<[^>]*>'), ' ').replaceAll(RegExp(r'\s+'), ' ').trim();
  }

  factory HouseRules.fromJson(Map<String, dynamic> json) => HouseRules(
        version: asInt(json['version'], fallback: asInt(json['house_rules_version'], fallback: 1)),
        html: (json['content_html'] ?? json['html']) as String?,
        text: (json['content'] ?? json['text']) as String?,
        accepted: asBool(json['accepted']),
      );
}

/// The acceptance receipt (`POST /stay/{booking}/house-rules/accept`).
class HouseRulesAcceptance {
  const HouseRulesAcceptance({required this.acceptedAt, required this.version});

  final DateTime? acceptedAt;
  final int version;

  factory HouseRulesAcceptance.fromJson(Map<String, dynamic> json) => HouseRulesAcceptance(
        acceptedAt: asDateTime(json['accepted_at']),
        version: asInt(json['house_rules_version'], fallback: 1),
      );
}

DateTime? _asDateOnly(Object? value) {
  if (value is String && value.length == 10) {
    return DateTime.tryParse('${value}T00:00:00Z')?.toUtc();
  }
  return null;
}
