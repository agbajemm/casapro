// WiFi repository (wifi.md 2.3, 3.4). `/me/wifi-cards` is NO-TENANT (the card
// resolves from the caller's active occupancy scopes). The reveal endpoint
// returns the plaintext password only through the audited, throttled path; the
// result is held in memory for the display session and never persisted
// (SECURITY.md F-mobile 10).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../../../api/models/json.dart';
import '../../../api/models/wifi_card.dart';

/// The transient result of a successful reveal. Never persisted.
class WifiReveal {
  const WifiReveal({
    required this.credentialId,
    required this.ssid,
    required this.password,
    required this.wifiQrFull,
    this.revealedAt,
  });

  final int credentialId;
  final String ssid;
  final String password;
  final String wifiQrFull;
  final DateTime? revealedAt;

  factory WifiReveal.fromJson(Map<String, dynamic> json) => WifiReveal(
        credentialId: asInt(json['credential_id']),
        ssid: asString(json['ssid']),
        password: asString(json['password']),
        wifiQrFull: asString(json['wifi_qr_full']),
        revealedAt: asDateTime(json['revealed_at']),
      );
}

class WifiRepository {
  WifiRepository(this._client);

  final ApiClient _client;

  Future<List<WifiCard>> cards() async {
    final ApiListResponse<WifiCard> res =
        await _client.getList<WifiCard>('/me/wifi-cards', WifiCard.fromJson, noTenant: true);
    return res.data;
  }

  /// Reveal-on-hold plaintext (wifi.md 3.4). Own-unit reveals need no step-up;
  /// broader scopes throw `403 forbidden` with `fields.step_up: required`.
  Future<WifiReveal> reveal(int credentialId) async {
    final ApiResponse<WifiReveal> res = await _client.post<WifiReveal>(
      '/wifi-credentials/$credentialId/reveal',
      WifiReveal.fromJson,
    );
    return res.data;
  }
}
