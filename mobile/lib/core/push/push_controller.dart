// PushController: orchestrates the push rail on top of the [PushProvider] seam.
//
// Responsibilities:
//   * initialize the provider (create channels) and read availability; when push
//     is inactive (no Firebase config, the dev default) it wires nothing and
//     never prompts, so the app runs fully on polling and the in-app center;
//   * device token lifecycle: register on login and on token rotation
//     (POST /me/devices via the F1 AuthRepository), and expose deregisterDevice()
//     for the logout hook to call before the token is wiped;
//   * the pre-permission moment: arm the glass card at the first minted visitor
//     code (notifyVisitorCodeMinted, called by F2) or the first successful login
//     into an estate (fallback), never at first launch, and only when the OS
//     permission is still undecided;
//   * mirror the app icon badge to the unread rollup;
//   * hand foreground messages and taps to the PushRouter.
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/api_error.dart';
import '../../auth/auth_repository.dart';
import '../../auth/auth_state.dart';
import '../config/providers.dart';
import '../notifications/notifications_controller.dart';
import 'push_channels.dart';
import 'push_message.dart';
import 'push_provider.dart';
import 'push_providers.dart';

/// Whether the pre-permission glass card is currently showing.
enum PrePermissionPhase { idle, armed }

/// What meaningful event armed the card. Drives nothing but the copy accent and
/// analytics-free reasoning; the card body is the same four beats either way.
enum PushTrigger { visitorCode, firstLogin }

class PushState {
  const PushState({
    this.availability = PushAvailability.inactiveNoConfig,
    this.permission = PushPermission.notDetermined,
    this.deviceId,
    this.prePermission = PrePermissionPhase.idle,
    this.armedTrigger,
  });

  final PushAvailability availability;
  final PushPermission permission;

  /// The device-registry id (POST /me/devices), held for the logout DELETE.
  final int? deviceId;

  final PrePermissionPhase prePermission;
  final PushTrigger? armedTrigger;

  bool get isArmed => prePermission == PrePermissionPhase.armed;

  PushState copyWith({
    PushAvailability? availability,
    PushPermission? permission,
    int? deviceId,
    PrePermissionPhase? prePermission,
    PushTrigger? armedTrigger,
    bool clearDeviceId = false,
    bool clearTrigger = false,
  }) {
    return PushState(
      availability: availability ?? this.availability,
      permission: permission ?? this.permission,
      deviceId: clearDeviceId ? null : (deviceId ?? this.deviceId),
      prePermission: prePermission ?? this.prePermission,
      armedTrigger: clearTrigger ? null : (armedTrigger ?? this.armedTrigger),
    );
  }
}

class PushController extends Notifier<PushState> {
  bool _initialized = false;

  PushProvider get _push => ref.read(pushProviderProvider);

  @override
  PushState build() => const PushState();

  /// Idempotent. Safe to call whenever a host mounts (it no-ops after the first
  /// run). Reads availability, and only when push is truly active does it attach
  /// listeners and register the device.
  Future<void> initialize() async {
    if (_initialized) return;
    _initialized = true;

    final PushAvailability availability = await _push.initialize(channels: casaPushChannels);
    final PushPermission permission = await _push.currentPermission();
    state = state.copyWith(availability: availability, permission: permission);

    if (availability != PushAvailability.active) {
      // Quiet degradation: no listeners, no prompt, no crash (ADDENDUM_B B1).
      return;
    }

    ref.onDispose(_push.onTokenRefresh.listen((_) => _registerDevice()).cancel);
    ref.onDispose(
      _push.onForegroundMessage
          .listen((PushMessage m) => ref.read(pushRouterProvider).handleForeground(m))
          .cancel,
    );
    ref.onDispose(
      _push.onNotificationTap
          .listen((PushMessage m) => ref.read(pushRouterProvider).handleTap(m))
          .cancel,
    );

    // App icon badge mirrors the same unread count the notifications center polls.
    ref.listen<int>(
      notificationsControllerProvider.select((NotificationsState s) => s.unreadCount),
      (_, int count) => _push.setBadgeCount(count),
      fireImmediately: true,
    );

    // Token lifecycle + the pre-permission fallback ride auth transitions.
    ref.listen<AuthState>(authControllerProvider, _onAuthChanged);

    // A terminated-state tap that launched the app.
    final PushMessage? initial = await _push.initialMessage();
    if (initial != null) {
      await ref.read(pushRouterProvider).handleTap(initial);
    }

    if (ref.read(authControllerProvider).isAuthenticated) {
      await _registerDevice();
    }
  }

  void _onAuthChanged(AuthState? previous, AuthState next) {
    final bool wasAuthed = previous?.isAuthenticated ?? false;

    if (!wasAuthed && next.isAuthenticated) {
      _registerDevice();
    }
    if (wasAuthed && !next.isAuthenticated) {
      // The token is gone by now; the server prunes the stale row on its next
      // failed send. The live DELETE happens in deregisterDevice(), invoked from
      // the auth logout hook before the wipe (see docs/qa/REQUESTS.md).
      state = state.copyWith(clearDeviceId: true);
    }

    // Fallback pre-permission trigger: the first successful login into an estate.
    // A real login moves unauthenticated -> authenticated (the login screen was
    // shown first), so this never fires at first launch or on a bootstrap resume
    // (which moves unknown -> authenticated).
    final bool loggedIn =
        previous?.phase == AuthPhase.unauthenticated && next.phase == AuthPhase.authenticated;
    if (loggedIn && !next.isStayer && next.estateId != null) {
      _armPrePermission(PushTrigger.firstLogin);
    }
  }

  /// Arms the pre-permission card, if push is active and the OS permission is
  /// still undecided. F2 calls [notifyVisitorCodeMinted]; the controller calls
  /// this itself for the login fallback.
  Future<void> _armPrePermission(PushTrigger trigger) async {
    if (state.availability != PushAvailability.active) return;
    final PushPermission perm = await _push.currentPermission();
    state = state.copyWith(permission: perm);
    if (perm != PushPermission.notDetermined) return; // never nag a decided user
    state = state.copyWith(prePermission: PrePermissionPhase.armed, armedTrigger: trigger);
  }

  /// The preferred trigger: the first visitor code the resident mints (F2's
  /// access-code flow). F2 calls this on a successful mint (docs/qa/REQUESTS.md).
  Future<void> notifyVisitorCodeMinted() => _armPrePermission(PushTrigger.visitorCode);

  /// The card's gold primary. This is the ONLY path that fires the native OS
  /// prompt (SYNTHESIS 2.4).
  Future<void> turnOnAlerts() async {
    final PushPermission result = await _push.requestPermission();
    state = state.copyWith(
      permission: result,
      prePermission: PrePermissionPhase.idle,
      clearTrigger: true,
    );
    if (result == PushPermission.granted) {
      await _registerDevice();
    }
  }

  /// The card's quiet secondary. Respected, and re-arms at the next meaningful
  /// event (the next visitor code or the next login), since each trigger simply
  /// checks the OS permission is still undecided.
  void maybeLater() {
    state = state.copyWith(prePermission: PrePermissionPhase.idle, clearTrigger: true);
  }

  /// Registers (or rotates) the device token. Best effort: a failure never blocks
  /// the user and retries on the next login or onTokenRefresh.
  Future<void> _registerDevice() async {
    final String? token = await _push.getToken();
    if (token == null) return;
    try {
      final RegisteredDevice device = await ref.read(authRepositoryProvider).registerDevice(
            platform: _platform(),
            model: _model(),
            appVersion: _appVersion,
            fcmToken: token,
          );
      state = state.copyWith(deviceId: device.id);
    } on ApiException {
      // Registration retries on the next meaningful event.
    }
  }

  /// Deletes the device row so a logged-out app holds no token (SECURITY.md
  /// F-mobile 6). Must be called while the bearer token is still live, i.e. from
  /// the auth logout hook before the local wipe.
  Future<void> deregisterDevice() async {
    final int? id = state.deviceId;
    if (id == null) return;
    try {
      await ref.read(authRepositoryProvider).deleteDevice(id);
    } on ApiException {
      // Even if the server call fails, the token is unusable once storage is
      // wiped and the server prunes it on the next failed send.
    }
    state = state.copyWith(clearDeviceId: true);
  }

  static const String _appVersion = '1.0.0';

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

  String _model() => 'CasaPro Mobile';
}
