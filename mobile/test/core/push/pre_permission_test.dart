// F5 DoD: the pre-permission moment. Asserts the four-beat card, that the native
// OS prompt fires ONLY from the primary tap, that "Maybe later" is respected and
// re-arms at the next meaningful event, that nothing prompts at first launch, and
// that push degrades quietly when there is no config.
import 'package:casapro_app/core/push/push.dart';
import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'push_test_kit.dart';

void main() {
  group('PrePermissionCard (four beats)', () {
    testWidgets('shows value, a redaction-safe example, frequency, and two actions',
        (WidgetTester tester) async {
      int turnOn = 0;
      int later = 0;
      tester.view.physicalSize = const Size(1080, 2280);
      tester.view.devicePixelRatio = 3;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      await tester.pumpWidget(
        ProviderScope(
          child: MaterialApp(
            theme: buildCasaTheme(CasaThemeMode.dark),
            home: Scaffold(
              body: PrePermissionCard(
                trigger: PushTrigger.visitorCode,
                onTurnOn: () => turnOn++,
                onMaybeLater: () => later++,
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Beat 1: value.
      expect(find.text('Know the moment it matters'), findsOneWidget);
      // Beat 2: a real-looking example that is redaction-safe (no code, balance,
      // OTP, or WiFi password anywhere in the copy).
      expect(find.text('Guest at the gate'), findsOneWidget);
      final Iterable<Text> texts = tester.widgetList<Text>(find.byType(Text));
      for (final Text t in texts) {
        final String s = (t.data ?? '').toLowerCase();
        expect(s.contains('password'), isFalse);
        expect(s.contains('otp'), isFalse);
        expect(RegExp(r'\b\d{4,6}\b').hasMatch(s), isFalse, reason: 'no raw codes: "$s"');
        expect(s.contains('₦'), isFalse);
      }
      // Beat 3: honest frequency.
      expect(find.textContaining('Quiet by default'), findsOneWidget);
      // Beat 4: the two actions.
      expect(find.text('Turn on alerts'), findsOneWidget);
      expect(find.text('Maybe later'), findsOneWidget);

      await tester.tap(find.text('Turn on alerts'));
      await tester.tap(find.text('Maybe later'));
      expect(turnOn, 1);
      expect(later, 1);
    });
  });

  group('PushController arming rules', () {
    test('never prompts at first launch (unauthenticated, no trigger)', () async {
      final FakePushProvider push = FakePushProvider.active();
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      await settle();

      expect(kit.container.read(pushControllerProvider).isArmed, isFalse);
      expect(push.permissionPrompts, 0);
    });

    test('arms on the first login into an estate, but does NOT prompt yet', () async {
      final FakePushProvider push = FakePushProvider.active();
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      kit.auth.loginInto(3);
      await settle();

      final PushState state = kit.container.read(pushControllerProvider);
      expect(state.isArmed, isTrue);
      expect(state.armedTrigger, PushTrigger.firstLogin);
      expect(push.permissionPrompts, 0, reason: 'the native prompt waits for the primary tap');
    });

    test('a bootstrap resume (no login transition) does not arm', () async {
      final FakePushProvider push = FakePushProvider.active();
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      // Authenticated BEFORE the push controller starts listening (resume).
      kit.auth.authenticatedWith(active: 3, estateIds: <int>[3]);
      await kit.container.read(pushControllerProvider.notifier).initialize();
      await settle();

      expect(kit.container.read(pushControllerProvider).isArmed, isFalse);
      expect(push.permissionPrompts, 0);
    });

    test('the native prompt fires only from the primary tap', () async {
      final FakePushProvider push = FakePushProvider.active();
      push.permissionOutcomeOnRequest = PushPermission.granted;
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      kit.auth.loginInto(3);
      await settle();
      expect(push.permissionPrompts, 0);

      await kit.container.read(pushControllerProvider.notifier).turnOnAlerts();
      expect(push.permissionPrompts, 1);
      final PushState state = kit.container.read(pushControllerProvider);
      expect(state.permission, PushPermission.granted);
      expect(state.isArmed, isFalse);
    });

    test('"Maybe later" is respected and re-arms at the next meaningful event', () async {
      final FakePushProvider push = FakePushProvider.active();
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      kit.auth.loginInto(3);
      await settle();
      expect(kit.container.read(pushControllerProvider).isArmed, isTrue);

      kit.container.read(pushControllerProvider.notifier).maybeLater();
      expect(kit.container.read(pushControllerProvider).isArmed, isFalse);
      expect(push.permissionPrompts, 0, reason: 'declining never prompts');

      // Next meaningful event: a minted visitor code re-arms.
      await kit.container.read(pushControllerProvider.notifier).notifyVisitorCodeMinted();
      await settle();
      expect(kit.container.read(pushControllerProvider).isArmed, isTrue);
      expect(kit.container.read(pushControllerProvider).armedTrigger, PushTrigger.visitorCode);
    });

    test('never nags once the OS permission is already decided', () async {
      final FakePushProvider push = FakePushProvider.active(permission: PushPermission.granted);
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      await kit.container.read(pushControllerProvider.notifier).notifyVisitorCodeMinted();
      await settle();

      expect(kit.container.read(pushControllerProvider).isArmed, isFalse);
    });

    test('quiet degradation: an inactive (no config) provider never arms or prompts',
        () async {
      final FakePushProvider push = FakePushProvider.inactive();
      final ({ProviderContainer container, FakeAuthController auth, RecordingAuthRepository repo}) kit =
          buildPushContainer(push);
      addTearDown(kit.container.dispose);

      await kit.container.read(pushControllerProvider.notifier).initialize();
      kit.auth.loginInto(3);
      await kit.container.read(pushControllerProvider.notifier).notifyVisitorCodeMinted();
      await settle();

      final PushState state = kit.container.read(pushControllerProvider);
      expect(state.availability, PushAvailability.inactiveNoConfig);
      expect(state.isArmed, isFalse);
      expect(push.permissionPrompts, 0);
    });
  });
}
