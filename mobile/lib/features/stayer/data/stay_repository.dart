// StayRepository: the `/stay/*` ability-scoped surface (shortlet.md Section 2).
//
// A stayer OTP token carries only `stay:{booking_id}`, `me:badge`, `me:wifi`
// (CONVENTIONS.md). This repository calls ONLY those ability-scoped endpoints;
// it never reaches documents, access-codes, invoices or /ai (the stayer UI never
// offers those, SECURITY.md F-mobile 7). A 403 from any call is surfaced, not
// retried, so a boundary breach shows up as a bug to fix rather than a silent
// loop.
//
// The `/stay/*` calls are sent NO-TENANT: a stayer never selects an estate, and
// the server resolves tenant context from the token's `shortlet_guest` occupancy
// (B5 note, docs/qa/REQUESTS.md).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../models/stay_models.dart';

class StayRepository {
  StayRepository(this._client);

  final ApiClient _client;

  /// `GET /stay/{booking}`: the welcome-pack session view.
  Future<StaySession> session(int bookingId) async {
    final ApiResponse<StaySession> res = await _client.getObject<StaySession>(
      '/stay/$bookingId',
      StaySession.fromJson,
      noTenant: true,
    );
    return res.data;
  }

  /// `GET /stay/{booking}/house-rules`: the rendered digital house rules.
  Future<HouseRules> houseRules(int bookingId) async {
    final ApiResponse<HouseRules> res = await _client.getObject<HouseRules>(
      '/stay/$bookingId/house-rules',
      HouseRules.fromJson,
      noTenant: true,
    );
    return res.data;
  }

  /// `POST /stay/{booking}/house-rules/accept`: records the signed acceptance
  /// with the stayer's typed signature and a server timestamp.
  Future<HouseRulesAcceptance> acceptHouseRules(int bookingId, {required String signatureName}) async {
    final ApiResponse<HouseRulesAcceptance> res = await _client.post<HouseRulesAcceptance>(
      '/stay/$bookingId/house-rules/accept',
      HouseRulesAcceptance.fromJson,
      body: <String, dynamic>{'signature_name': signatureName, 'accepted': true},
      noTenant: true,
    );
    return res.data;
  }

  /// Reveal-on-hold for the booking WiFi card. wifi.md Section 4 permits the
  /// stayer to reveal their OWN booking card before checkout; the plaintext is
  /// returned only here and is held in memory for the display session only
  /// (SECURITY.md F-mobile 10). An expired card returns 409; a scope breach
  /// returns 403; both are surfaced honestly by the caller.
  ///
  /// See docs/qa/REQUESTS.md: shortlet.md lists "WiFi reveal" among the stayer
  /// 403 set while wifi.md Section 4 permits the stayer's own-card reveal. The
  /// client follows wifi.md and degrades to a designed state on a 403.
  Future<WifiReveal> revealWifi({required int credentialId}) async {
    final ApiResponse<WifiReveal> res = await _client.post<WifiReveal>(
      '/wifi-credentials/$credentialId/reveal',
      WifiReveal.fromJson,
      noTenant: true,
    );
    return res.data;
  }
}
