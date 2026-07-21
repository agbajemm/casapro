// F1 foundation integration test (DoD): boot the app, reach the login screen,
// complete the seeded resident login against the LIVE local API, land on the
// resident shell, and confirm the estate switcher lists Harbor Point Residences.
//
// Runs against the live API on any device. The base URL is a build-time config:
//   - host / iOS simulator / web:  http://127.0.0.1:8000 (the default)
//   - Android emulator:            pass --dart-define=CASA_API_BASE=http://10.0.2.2:8000
//
// Run (API must be serving on 127.0.0.1:8000, `php artisan serve`):
//   flutter test integration_test/foundation/resident_login_test.dart
//     [--dart-define=CASA_API_BASE=http://10.0.2.2:8000]
//
// Note: the ambient field and skeletons loop forever, so this test forces
// reduce-motion on (freezing loops) and uses explicit pump loops instead of
// pumpAndSettle, which would never settle against a continuous animation.
import 'package:casapro_app/core/app.dart';
import 'package:casapro_app/core/config/bootstrap.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';
import 'package:integration_test/integration_test.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  Future<void> settle(WidgetTester tester, {int steps = 8}) async {
    for (int i = 0; i < steps; i++) {
      await tester.pump(const Duration(milliseconds: 120));
    }
  }

  testWidgets('seeded resident logs in and lands on the shell with the estate switcher',
      (WidgetTester tester) async {
    final Box<String> badgeBox = await openBadgeBox();
    final ProviderContainer container = ProviderContainer(
      overrides: [
        badgeBoxProvider.overrideWithValue(badgeBox),
        // Freeze ambient / skeleton loops so pump loops are deterministic.
        reduceMotionProvider.overrideWithValue(true),
      ],
    );
    addTearDown(container.dispose);

    // Start clean: no stored session -> login screen.
    await container.read(authControllerProvider.notifier).forceLogout();
    await container.read(authControllerProvider.notifier).bootstrap();

    await tester.pumpWidget(
      UncontrolledProviderScope(container: container, child: const CasaApp()),
    );
    await settle(tester);

    // 1. We are on the login screen.
    expect(find.text('Welcome back'), findsOneWidget);

    // 2. Enter the seeded resident credentials.
    final Finder fields = find.byType(TextField);
    await tester.enterText(fields.at(0), 'resident1@harborpoint.test');
    await tester.enterText(fields.at(1), 'CasaPro!2026');
    await settle(tester, steps: 3);

    // 3. Submit and let the live login + /me + /me/estates round-trips settle.
    await tester.tap(find.widgetWithText(CasaButton, 'Sign in'));
    for (int i = 0; i < 80 && find.text('Welcome back').evaluate().isNotEmpty; i++) {
      await tester.pump(const Duration(milliseconds: 250));
    }
    await settle(tester);

    // 4. We left the login screen and landed on the resident shell.
    expect(find.text('Welcome back'), findsNothing);
    expect(find.text('Home'), findsOneWidget);
    expect(find.text('Badge'), findsOneWidget);

    // 5. The estate switcher lists Harbor Point Residences.
    expect(find.text('Harbor Point Residences'), findsWidgets);
  });
}
