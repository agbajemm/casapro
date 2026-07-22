// AuthController: owns the session lifecycle. Bootstrap reads secure storage;
// login / OTP hydrate the session; the estate switcher and step-up are wired for
// the surfaces F2/F3 gate; logout wipes storage AND the offline credential cache
// and deregisters the device (SECURITY.md F-mobile 6, 12).
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/api_error.dart';
import '../api/models/estate.dart';
import '../api/models/user.dart';
import '../core/config/providers.dart';
import '../core/push/push_providers.dart';
import '../core/storage/secure_token_store.dart';
import 'auth_repository.dart';
import 'auth_state.dart';

class AuthController extends Notifier<AuthState> {
  int? _deviceId; // in-memory device registry id for logout DELETE

  AuthRepository get _repo => ref.read(authRepositoryProvider);
  SecureTokenStore get _store => ref.read(secureTokenStoreProvider);

  @override
  AuthState build() => const AuthState();

  /// Reads persisted session and hydrates. Call once at app start. Safe to fail
  /// closed: any error lands the user on the login screen.
  Future<void> bootstrap() async {
    final StoredSession? stored = await _store.read();
    if (stored == null) {
      state = state.copyWith(phase: AuthPhase.unauthenticated);
      return;
    }
    final int? estateId = await _store.readEstateId();
    // Prime the in-memory token so the API client authenticates the /me calls.
    state = state.copyWith(
      phase: AuthPhase.authenticated,
      token: stored.token,
      abilities: stored.abilities,
      estateId: estateId,
    );
    try {
      await _hydrate();
    } on ApiException catch (e) {
      if (e.isUnauthenticated) {
        await forceLogout();
      }
      // Other errors (offline) keep the primed session; screens read the cache.
    }
  }

  /// Password login (resident/staff). On a TOTP conflict, transitions to
  /// [AuthPhase.totpRequired] and rethrows so the UI can route to step-up.
  Future<void> login({required String email, required String password}) async {
    try {
      final AuthToken auth = await _repo.login(
        email: email,
        password: password,
        deviceName: _deviceName(),
      );
      await _establishSession(auth, abilities: const <String>{});
    } on ApiException catch (e) {
      if (e.code == ApiErrorCode.conflict && e.fields['totp'] == 'required') {
        state = state.copyWith(phase: AuthPhase.totpRequired, pendingTotpEmail: email);
      }
      rethrow;
    }
  }

  /// Stayer OTP request (uniform-time; never reveals whether the email exists).
  Future<void> requestOtp(String email) => _repo.requestOtp(email);

  /// Stayer OTP verify: establishes a booking-scoped session.
  Future<void> verifyOtp({required String email, required String code}) async {
    final AuthToken auth = await _repo.verifyOtp(email: email, code: code, deviceName: _deviceName());
    // The response does not echo abilities; the OTP path is by definition a
    // stayer token (CONVENTIONS.md), scoped to badge + wifi + its booking.
    await _establishSession(auth, abilities: const <String>{'stay', 'me:badge', 'me:wifi'});
  }

  /// Switches the active estate (drives X-Estate-Id). Persisted so it survives
  /// relaunch. Membership is re-checked server-side on every tenant call.
  Future<void> selectEstate(int estateId) async {
    if (!state.estates.any((EstateMembership e) => e.estateId == estateId)) return;
    await _store.saveEstateId(estateId);
    state = state.copyWith(estateId: estateId);
  }

  /// Arms a step-up window (core.md 3.6) for a sensitive surface.
  Future<void> stepUp({required String method, required String code}) async {
    final StepUpResult result = await _repo.stepUp(method: method, code: code);
    state = state.copyWith(steppedUpUntil: result.steppedUpUntil);
  }

  /// Full logout: server revoke + device deregister, then wipe all local state.
  Future<void> logout() async {
    try {
      final int? deviceId = _deviceId;
      if (deviceId != null) await _repo.deleteDevice(deviceId);
      await _repo.logout();
    } on ApiException {
      // Even if the server call fails, we still wipe locally below.
    }
    // Deregister the F5 push device while the bearer token is still live (a
    // phase listener cannot reach it after the wipe). Self-guards to a no-op when
    // push is inactive (FakePushProvider / no Firebase config); wrapped so a push
    // failure never breaks logout idempotency.
    try {
      await ref.read(pushControllerProvider.notifier).deregisterDevice();
    } catch (_) {
      // Push rail may be unavailable (tests / no config); logout still proceeds.
    }
    await forceLogout();
  }

  /// Wipes local state without server calls (used on an unrecoverable 401 and by
  /// [logout]). A logged-out app holds no token or cached credential.
  Future<void> forceLogout() async {
    final int? userId = state.user?.id;
    if (userId != null) {
      try {
        await ref.read(offlineCacheProvider).wipeForLogout(userId);
      } catch (_) {
        // Cache may be unopened (tests); nothing to wipe.
      }
    }
    await _store.wipe();
    _deviceId = null;
    state = const AuthState(phase: AuthPhase.unauthenticated);
  }

  // ---- internals ----------------------------------------------------------

  Future<void> _establishSession(AuthToken auth, {required Set<String> abilities}) async {
    await _store.save(StoredSession(token: auth.token, userId: auth.user.id, abilities: abilities));
    state = state.copyWith(
      phase: AuthPhase.authenticated,
      token: auth.token,
      user: auth.user,
      abilities: abilities,
    );
    await _hydrate();
    await _registerDevice();
  }

  /// Loads /me, /me/estates and picks a default estate. Stayers skip the estate
  /// switcher (their token is not tenant-scoped that way).
  Future<void> _hydrate() async {
    final User user = await _repo.me();
    List<EstateMembership> estates = const <EstateMembership>[];
    if (!state.isStayer) {
      estates = await _repo.estates();
    }
    int? estateId = state.estateId;
    if ((estateId == null || !estates.any((EstateMembership e) => e.estateId == estateId)) &&
        estates.isNotEmpty) {
      estateId = estates.first.estateId;
      await _store.saveEstateId(estateId);
    }
    state = state.copyWith(
      phase: AuthPhase.authenticated,
      user: user,
      estates: estates,
      estateId: estateId,
    );
  }

  /// Best-effort device registration. The real FCM token comes from the push
  /// rail (F5 / B9); a failure here never blocks login.
  Future<void> _registerDevice() async {
    try {
      final RegisteredDevice device = await _repo.registerDevice(
        platform: _platform(),
        model: 'CasaPro Mobile',
        appVersion: '1.0.0',
      );
      _deviceId = device.id;
    } on ApiException {
      _deviceId = null;
    }
  }

  String _platform() {
    switch (defaultTargetPlatform) {
      case TargetPlatform.iOS:
        return 'ios';
      case TargetPlatform.android:
        return 'android';
      default:
        return 'other';
    }
  }

  String _deviceName() => 'CasaPro on ${_platform()}';
}
