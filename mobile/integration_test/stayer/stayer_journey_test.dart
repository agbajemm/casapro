// Stayer journey integration test (DoD): OTP request and verify through to the
// Welcome pack, using the seeded stayer stayer@harborpoint.test against the live
// local API (http://127.0.0.1:8000; php artisan serve, seeded).
//
// Runs on any device. The base URL is a build-time config:
//   - host / iOS simulator:  http://127.0.0.1:8000 (default)
//   - Android emulator:      --dart-define=CASA_API_BASE=http://10.0.2.2:8000
//
// The OTP code is single-use and delivered out of band (email/notification), so
// an automated run cannot read it. The verify + welcome-pack leg therefore runs
// only when the operator supplies the freshly issued code and the booking id:
//   --dart-define=CASA_OTP_CODE=123456 --dart-define=CASA_STAY_BOOKING=5501
// Without them the test still exercises the live OTP-request leg and marks the
// verify leg skipped (Q3 deferral: a dev-only OTP-retrieval seam is requested in
// docs/qa/REQUESTS.md so CI can complete the full journey unattended).
import 'package:casapro_app/core/config/bootstrap.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/stayer/state/stay_controller.dart';
import 'package:casapro_app/features/stayer/ui/stayer_welcome_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';
import 'package:integration_test/integration_test.dart';

const String _stayerEmail = 'stayer@harborpoint.test';
const String _otpCode = String.fromEnvironment('CASA_OTP_CODE');
const String _bookingRaw = String.fromEnvironment('CASA_STAY_BOOKING');

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  Future<void> settle(WidgetTester tester, {int steps = 8}) async {
    for (int i = 0; i < steps; i++) {
      await tester.pump(const Duration(milliseconds: 120));
    }
  }

  Future<ProviderContainer> boot() async {
    final Box<String> badgeBox = await openBadgeBox();
    final ProviderContainer container = ProviderContainer(
      overrides: [
        badgeBoxProvider.overrideWithValue(badgeBox),
        reduceMotionProvider.overrideWithValue(true),
      ],
    );
    addTearDown(container.dispose);
    await container.read(authControllerProvider.notifier).forceLogout();
    await container.read(authControllerProvider.notifier).bootstrap();
    return container;
  }

  testWidgets('OTP request against the live API succeeds (uniform-time response)', (tester) async {
    final ProviderContainer container = await boot();
    // Uniform-time response; never reveals whether the email exists, and never
    // throws for a valid request.
    await container.read(authControllerProvider.notifier).requestOtp(_stayerEmail);
    await settle(tester);
  });

  testWidgets(
    'OTP verify through to the Welcome pack',
    (tester) async {
      final ProviderContainer container = await boot();
      final int bookingId = int.parse(_bookingRaw);

      // The operator supplies a code they issued out of band; verify establishes
      // the booking-scoped stayer session.
      await container
          .read(authControllerProvider.notifier)
          .verifyOtp(email: _stayerEmail, code: _otpCode);
      await settle(tester);

      expect(container.read(authControllerProvider).isStayer, isTrue);

      await tester.pumpWidget(
        UncontrolledProviderScope(
          container: container,
          child: MaterialApp(
            theme: buildCasaTheme(CasaThemeMode.dark),
            home: StayerWelcomeScreen(bookingId: bookingId),
          ),
        ),
      );
      await container.read(stayControllerProvider.notifier).load(bookingId);
      for (int i = 0; i < 40 && container.read(stayControllerProvider).session == null; i++) {
        await tester.pump(const Duration(milliseconds: 150));
      }

      // The Welcome pack (or the pre-stay stack) is on screen with the greeting.
      expect(find.textContaining('Welcome'), findsWidgets);
    },
    // Skipped unless the operator supplies a freshly issued code and the booking
    // id (Q3 deferral: a dev-only OTP-retrieval seam is requested in
    // docs/qa/REQUESTS.md so CI can complete this leg unattended).
    skip: _otpCode.isEmpty || _bookingRaw.isEmpty,
  );
}
