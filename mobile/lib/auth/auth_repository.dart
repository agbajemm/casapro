// AuthRepository: thin wrapper over ApiClient for the auth + /me surface
// (core.md 2.2, 2.3). Every call here is NO-TENANT (auth and /me are
// tenant-agnostic per CONVENTIONS.md).
import '../api/api_client.dart';
import '../api/envelope.dart';
import '../api/models/estate.dart';
import '../api/models/json.dart';
import '../api/models/occupancy.dart';
import '../api/models/user.dart';

/// Result of a step-up (core.md 3.6).
class StepUpResult {
  const StepUpResult({required this.steppedUpUntil});
  final DateTime? steppedUpUntil;
}

/// Result of registering a device (core.md 2.3 POST /me/devices).
class RegisteredDevice {
  const RegisteredDevice({required this.id});
  final int id;
}

class AuthRepository {
  AuthRepository(this._client);

  final ApiClient _client;

  /// Password login. Throws [ApiException] conflict (fields.totp) when a
  /// privileged account must complete TOTP.
  Future<AuthToken> login({
    required String email,
    required String password,
    required String deviceName,
  }) async {
    final ApiResponse<AuthToken> res = await _client.post<AuthToken>(
      '/auth/login',
      AuthToken.fromJson,
      body: <String, dynamic>{'email': email, 'password': password, 'device_name': deviceName},
      noTenant: true,
      isPublic: true,
    );
    return res.data;
  }

  /// Stayer OTP request (uniform-time response). No data of interest returned.
  Future<void> requestOtp(String email) async {
    await _client.postVoid('/auth/otp/request', body: <String, dynamic>{'email': email}, noTenant: true);
  }

  /// Stayer OTP verify: returns a booking-scoped token.
  Future<AuthToken> verifyOtp({
    required String email,
    required String code,
    required String deviceName,
  }) async {
    final ApiResponse<AuthToken> res = await _client.post<AuthToken>(
      '/auth/otp/verify',
      AuthToken.fromJson,
      body: <String, dynamic>{'email': email, 'code': code, 'device_name': deviceName},
      noTenant: true,
      isPublic: true,
    );
    return res.data;
  }

  /// Arms a step-up window (core.md 3.6). [method] is `password` or `totp`.
  Future<StepUpResult> stepUp({required String method, required String code}) async {
    final ApiResponse<StepUpResult> res = await _client.post<StepUpResult>(
      '/auth/step-up',
      (Map<String, dynamic> json) =>
          StepUpResult(steppedUpUntil: asDateTime(json['stepped_up_until'])),
      body: <String, dynamic>{'method': method, 'code': code},
      noTenant: true,
    );
    return res.data;
  }

  Future<void> logout() async {
    await _client.postVoid('/auth/logout', noTenant: true);
  }

  Future<User> me() async {
    final ApiResponse<User> res = await _client.getObject<User>('/me', User.fromJson, noTenant: true);
    return res.data;
  }

  Future<List<EstateMembership>> estates() async {
    final ApiListResponse<EstateMembership> res =
        await _client.getList<EstateMembership>('/me/estates', EstateMembership.fromJson, noTenant: true);
    return res.data;
  }

  Future<List<Occupancy>> occupancies() async {
    final ApiListResponse<Occupancy> res =
        await _client.getList<Occupancy>('/me/occupancies', Occupancy.fromJson, noTenant: true);
    return res.data;
  }

  /// Registers an FCM device (core.md 2.3). The FCM token is supplied by the
  /// push rail (F5 / B9); F1 sends whatever is available and treats failure as
  /// non-fatal (registration retries on the next login / onTokenRefresh).
  Future<RegisteredDevice> registerDevice({
    required String platform,
    required String model,
    required String appVersion,
    String? fcmToken,
  }) async {
    final ApiResponse<RegisteredDevice> res = await _client.post<RegisteredDevice>(
      '/me/devices',
      (Map<String, dynamic> json) => RegisteredDevice(id: asInt(json['id'])),
      body: <String, dynamic>{
        'fcm_token': fcmToken,
        'platform': platform,
        'model': model,
        'app_version': appVersion,
      },
      noTenant: true,
    );
    return res.data;
  }

  Future<void> deleteDevice(int id) async {
    await _client.delete('/me/devices/$id', noTenant: true);
  }
}
