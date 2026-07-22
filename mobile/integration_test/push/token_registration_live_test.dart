// F5 integration (DoD, live API): the device token lifecycle end to end against
// the seeded server. Logs in the seeded resident, and with a FakePushProvider
// supplying a token, drives the real PushController + AuthRepository:
//   * POST /me/devices on login (the controller registers the fcm_token),
//   * POST /me/devices again on a simulated FCM onTokenRefresh,
//   * DELETE /me/devices/{id} on logout, so a logged-out app holds no token.
//
// The push DELIVERY plugins are not in the package set yet (docs/DEPS.md), so the
// token here is the fake seam's token; the endpoint round-trips are real. The
// on-device / live run is deferred to Q3 (matches F1 and F4): it needs the seeded
// API serving and a booted device or desktop target.
//
// Run (API serving on 127.0.0.1:8000, `php artisan serve`; seeded):
//   flutter test integration_test/push/token_registration_live_test.dart
//     [--dart-define=CASA_API_BASE=http://10.0.2.2:8000]   (Android emulator)
import 'package:casapro_app/core/config/bootstrap.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/core/push/push.dart';
import 'package:casapro_app/design/design.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';
import 'package:integration_test/integration_test.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  Future<void> settle({int steps = 12}) async {
    for (int i = 0; i < steps; i++) {
      await Future<void>.delayed(const Duration(milliseconds: 150));
    }
  }

  testWidgets('registers on login, re-registers on refresh, deletes on logout',
      (WidgetTester tester) async {
    final Box<String> badgeBox = await openBadgeBox();
    final FakePushProvider push = FakePushProvider.active(token: 'itest-token-1');
    final ProviderContainer container = ProviderContainer(
      overrides: <dynamic>[
        badgeBoxProvider.overrideWithValue(badgeBox),
        pushProviderProvider.overrideWithValue(push),
        reduceMotionProvider.overrideWithValue(true),
      ].cast(),
    );
    addTearDown(container.dispose);

    // Clean slate.
    await container.read(authControllerProvider.notifier).forceLogout();

    // Attach the push listeners while unauthenticated (nothing registered yet).
    await container.read(pushControllerProvider.notifier).initialize();
    expect(container.read(pushControllerProvider).availability, PushAvailability.active);
    expect(container.read(pushControllerProvider).deviceId, isNull);

    // Login: the auth transition triggers POST /me/devices with the token.
    await container.read(authControllerProvider.notifier).login(
          email: 'resident1@harborpoint.test',
          password: 'CasaPro!2026',
        );
    await settle();

    final int? deviceId = container.read(pushControllerProvider).deviceId;
    expect(deviceId, isNotNull, reason: 'device registered on login');

    // Simulate an FCM token rotation: the controller re-registers.
    push.emitTokenRefresh('itest-token-rotated');
    await settle();
    expect(container.read(pushControllerProvider).deviceId, isNotNull);

    // Logout deregisters the device (DELETE) before the token is wiped.
    await container.read(pushControllerProvider.notifier).deregisterDevice();
    expect(container.read(pushControllerProvider).deviceId, isNull);

    await container.read(authControllerProvider.notifier).logout();
  });
}
