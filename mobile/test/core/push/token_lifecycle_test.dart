// F5 token lifecycle (push.md, SECURITY.md F-mobile 6): register the device on
// login and on onTokenRefresh (POST /me/devices with the real fcm_token), and
// delete it on logout (DELETE /me/devices/{id}) so a logged-out app holds no
// token. Driven offline through the recording repository; the on-device run
// against the live API is the integration test.
import 'package:casapro_app/core/push/push.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'push_test_kit.dart';

void main() {
  test('registers the device with the FCM token on login', () async {
    final FakePushProvider push = FakePushProvider.active(token: 'tok-login');
    final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
        buildPushContainer(push);
    addTearDown(kit.container.dispose);

    await kit.container.read(pushControllerProvider.notifier).initialize();
    kit.auth.loginInto(3);
    await settle();

    expect(kit.repo.registeredTokens, contains('tok-login'));
    expect(kit.container.read(pushControllerProvider).deviceId, 88);
  });

  test('re-registers on an FCM token refresh', () async {
    final FakePushProvider push = FakePushProvider.active(token: 'tok-1');
    final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
        buildPushContainer(push);
    addTearDown(kit.container.dispose);

    await kit.container.read(pushControllerProvider.notifier).initialize();
    push.emitTokenRefresh('tok-rotated');
    await settle();

    expect(kit.repo.registeredTokens, contains('tok-rotated'));
  });

  test('deregisters the device on logout (DELETE before the token is wiped)', () async {
    final FakePushProvider push = FakePushProvider.active(token: 'tok-1');
    push.permissionOutcomeOnRequest = PushPermission.granted;
    final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
        buildPushContainer(push);
    addTearDown(kit.container.dispose);

    await kit.container.read(pushControllerProvider.notifier).initialize();
    kit.auth.loginInto(3);
    await settle();
    expect(kit.container.read(pushControllerProvider).deviceId, 88);

    await kit.container.read(pushControllerProvider.notifier).deregisterDevice();

    expect(kit.repo.deletedIds, contains(88));
    expect(kit.container.read(pushControllerProvider).deviceId, isNull);
  });

  test('an inactive provider registers nothing (no token, no call)', () async {
    final FakePushProvider push = FakePushProvider.inactive();
    final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
        buildPushContainer(push);
    addTearDown(kit.container.dispose);

    await kit.container.read(pushControllerProvider.notifier).initialize();
    kit.auth.loginInto(3);
    push.emitTokenRefresh('never-used');
    await settle();

    expect(kit.repo.registeredTokens, isEmpty);
  });
}
