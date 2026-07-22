// PushProvider: the thin seam over firebase_messaging (delivery) plus
// flutter_local_notifications (foreground display). Those packages are requested
// through docs/DEPS.md and are not yet in the package set, so the push layer is
// written against this interface with a fake implementation
// ([FakePushProvider]) so `flutter analyze` stays clean and the app is never
// blocked (F5.md Laws). When the real plugins land, a `FcmPushProvider`
// implements this same surface with zero changes above it.
import 'push_channels.dart';
import 'push_message.dart';

abstract interface class PushProvider {
  /// Creates the Android channels / iOS categories and returns whether delivery
  /// is actually available. In dev (no google-services.json) this returns
  /// [PushAvailability.inactiveNoConfig] and the layer degrades quietly.
  Future<PushAvailability> initialize({required List<PushChannelSpec> channels});

  /// The current OS permission verdict without prompting.
  Future<PushPermission> currentPermission();

  /// Triggers the native OS permission prompt. Called only from the
  /// pre-permission card's primary tap (SYNTHESIS 2.4).
  Future<PushPermission> requestPermission();

  /// The current registration token, or null when unavailable (no config, or
  /// permission not yet granted on platforms that gate the token).
  Future<String?> getToken();

  /// Emits a fresh token on FCM rotation. The client re-registers the device
  /// (push.md token rotation).
  Stream<String> get onTokenRefresh;

  /// Foreground messages. Rendered as a local notification unless the user is
  /// already on the exact target screen (ADDENDUM_B B5 foreground suppression).
  Stream<PushMessage> get onForegroundMessage;

  /// A tap on a delivered notification while the app is running in the
  /// background. Resolves through the PushRouter.
  Stream<PushMessage> get onNotificationTap;

  /// The message that launched the app from a terminated state, if any.
  Future<PushMessage?> initialMessage();

  /// Shows a local notification for a foreground message (never more than the
  /// template copy, B3 redaction rule).
  Future<void> showLocalNotification(PushMessage message);

  /// Mirrors the app icon badge to the unread rollup (the same count the F1
  /// notifications center polls).
  Future<void> setBadgeCount(int count);

  Future<void> dispose();
}
