// WiFi Connectivity Card DTO (wifi.md 3.3 GET /me/wifi-cards). Never carries a
// plaintext password: the base card's `wifi_qr` has an empty `P:` segment and
// `has_password` gates the reveal-on-hold affordance (SECURITY.md 10).
import 'json.dart';

class WifiCard {
  const WifiCard({
    required this.networkId,
    required this.ssid,
    required this.scope,
    required this.securityType,
    required this.hasPassword,
    required this.wifiQr,
    this.instructionsHtml,
    this.credentialId,
    this.expiresAt,
    this.status = 'active',
    this.canReveal = false,
    this.canRotate = false,
  });

  final int networkId;
  final String ssid;
  final String scope;
  final String securityType;
  final bool hasPassword;

  /// `WIFI:T:{type};S:{ssid};P:;;` with an EMPTY password segment on the base
  /// card. The client fills the password only after a successful reveal.
  final String wifiQr;
  final String? instructionsHtml;
  final int? credentialId;
  final DateTime? expiresAt;

  /// active / expired (stayer card at checkout, wifi.md Section 4).
  final String status;
  final bool canReveal;
  final bool canRotate;

  bool get isExpired => status.toLowerCase() == 'expired';

  factory WifiCard.fromJson(Map<String, dynamic> json) => WifiCard(
        networkId: asInt(json['network_id']),
        ssid: asString(json['ssid']),
        scope: asString(json['scope']),
        securityType: asString(json['security_type']),
        hasPassword: asBool(json['has_password']),
        wifiQr: asString(json['wifi_qr']),
        instructionsHtml: json['instructions_html'] as String?,
        credentialId: asIntOrNull(json['credential_id']),
        expiresAt: asDateTime(json['expires_at']),
        status: asString(json['status'], fallback: 'active'),
        canReveal: asBool(json['can_reveal']),
        canRotate: asBool(json['can_rotate']),
      );

  /// Round-trips the non-secret card fields for the offline cache (no password
  /// is ever stored, per SECURITY.md 10/11).
  Map<String, dynamic> toJson() => <String, dynamic>{
        'network_id': networkId,
        'ssid': ssid,
        'scope': scope,
        'security_type': securityType,
        'has_password': hasPassword,
        'wifi_qr': wifiQr,
        'instructions_html': instructionsHtml,
        'credential_id': credentialId,
        'expires_at': expiresAt?.toIso8601String(),
        'status': status,
        'can_reveal': canReveal,
        'can_rotate': canRotate,
      };
}
