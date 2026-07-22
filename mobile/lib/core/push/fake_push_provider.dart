// FakePushProvider: the [PushProvider] used until firebase_messaging and
// flutter_local_notifications land (docs/DEPS.md), and the driver every test
// injects.
//
// Two shapes:
//   * FakePushProvider.inactive() is the dev / no-config default. It reports
//     [PushAvailability.inactiveNoConfig], hands back no token, and never emits,
//     so the push layer degrades quietly: no crash, no permission prompt, the app
//     runs fully on polling and the in-app center (ADDENDUM_B B1).
//   * FakePushProvider.active(...) simulates a configured device for tests:
//     controllable permission, a token, and streams a test can push messages
//     through. It records the local notifications shown and the badge counts set
//     so assertions can prove the foreground-suppression and badge rules.
import 'dart:async';

import 'push_channels.dart';
import 'push_message.dart';
import 'push_provider.dart';

class FakePushProvider implements PushProvider {
  FakePushProvider({
    required this.availability,
    PushPermission permission = PushPermission.notDetermined,
    String? token,
  }) {
    _permission = permission;
    _token = token;
  }

  /// Dev / no-config default: push is inactive and silent.
  factory FakePushProvider.inactive() =>
      FakePushProvider(availability: PushAvailability.inactiveNoConfig);

  /// A configured device for tests. Defaults to a not-yet-decided permission so
  /// the pre-permission moment can arm.
  factory FakePushProvider.active({
    PushPermission permission = PushPermission.notDetermined,
    String token = 'fake-fcm-token',
  }) =>
      FakePushProvider(
        availability: PushAvailability.active,
        permission: permission,
        token: token,
      );

  final PushAvailability availability;
  late PushPermission _permission;
  late String? _token;

  final StreamController<String> _tokenRefresh = StreamController<String>.broadcast();
  final StreamController<PushMessage> _foreground = StreamController<PushMessage>.broadcast();
  final StreamController<PushMessage> _tap = StreamController<PushMessage>.broadcast();
  PushMessage? _initialMessage;

  /// Records for assertions.
  final List<PushMessage> shownNotifications = <PushMessage>[];
  final List<int> badgeCounts = <int>[];
  List<PushChannelSpec> createdChannels = const <PushChannelSpec>[];
  int permissionPrompts = 0;

  // ---- test drivers -------------------------------------------------------

  /// Grants (or denies) the next [requestPermission] call, as the OS would.
  PushPermission permissionOutcomeOnRequest = PushPermission.granted;

  void emitTokenRefresh(String token) {
    _token = token;
    _tokenRefresh.add(token);
  }

  void emitForeground(PushMessage message) => _foreground.add(message);

  void emitTap(PushMessage message) => _tap.add(message);

  void setInitialMessage(PushMessage? message) => _initialMessage = message;

  // ---- PushProvider -------------------------------------------------------

  @override
  Future<PushAvailability> initialize({required List<PushChannelSpec> channels}) async {
    createdChannels = channels;
    return availability;
  }

  @override
  Future<PushPermission> currentPermission() async => _permission;

  @override
  Future<PushPermission> requestPermission() async {
    permissionPrompts++;
    _permission = permissionOutcomeOnRequest;
    return _permission;
  }

  @override
  Future<String?> getToken() async =>
      availability == PushAvailability.active ? _token : null;

  @override
  Stream<String> get onTokenRefresh => _tokenRefresh.stream;

  @override
  Stream<PushMessage> get onForegroundMessage => _foreground.stream;

  @override
  Stream<PushMessage> get onNotificationTap => _tap.stream;

  @override
  Future<PushMessage?> initialMessage() async => _initialMessage;

  @override
  Future<void> showLocalNotification(PushMessage message) async {
    shownNotifications.add(message);
  }

  @override
  Future<void> setBadgeCount(int count) async {
    badgeCounts.add(count);
  }

  @override
  Future<void> dispose() async {
    await _tokenRefresh.close();
    await _foreground.close();
    await _tap.close();
  }
}
