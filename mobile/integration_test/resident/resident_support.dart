// Shared harness for the resident golden-journey integration tests (F2 DoD).
// Boots the real app against the live seeded API and logs in the seeded resident
// (resident1@harborpoint.test / CasaPro!2026).
//
// Base URL is a build-time config (ApiConfig.fromEnvironment):
//   host / iOS simulator / desktop: http://127.0.0.1:8000 (default)
//   Android emulator: pass --dart-define=CASA_API_BASE=http://10.0.2.2:8000
//
// Reduce-motion is forced ON so the ambient field, skeletons and signature
// animations do not loop forever (pump loops stay deterministic; the app never
// settles otherwise).
import 'package:casapro_app/core/app.dart';
import 'package:casapro_app/core/config/bootstrap.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';

const String kResidentEmail = 'resident1@harborpoint.test';
const String kResidentPassword = 'CasaPro!2026';

Future<void> pumpSteps(WidgetTester tester, {int steps = 8, int ms = 120}) async {
  for (int i = 0; i < steps; i++) {
    await tester.pump(Duration(milliseconds: ms));
  }
}

/// Boots the app clean, logs in the seeded resident, and lands on the shell.
/// Returns the container so callers can dispose it.
Future<ProviderContainer> bootAndLogin(WidgetTester tester) async {
  final Box<String> badgeBox = await openBadgeBox();
  final ProviderContainer container = ProviderContainer(
    overrides: [
      badgeBoxProvider.overrideWithValue(badgeBox),
      reduceMotionProvider.overrideWithValue(true),
    ],
  );

  await container.read(authControllerProvider.notifier).forceLogout();
  await container.read(authControllerProvider.notifier).bootstrap();

  await tester.pumpWidget(
    UncontrolledProviderScope(container: container, child: const CasaApp()),
  );
  await pumpSteps(tester);

  // Login screen -> enter credentials -> sign in.
  expect(find.text('Welcome back'), findsOneWidget);
  final Finder fields = find.byType(TextField);
  await tester.enterText(fields.at(0), kResidentEmail);
  await tester.enterText(fields.at(1), kResidentPassword);
  await pumpSteps(tester, steps: 3);
  await tester.tap(find.widgetWithText(CasaButton, 'Sign in'));

  for (int i = 0; i < 80 && find.text('Welcome back').evaluate().isNotEmpty; i++) {
    await tester.pump(const Duration(milliseconds: 250));
  }
  await pumpSteps(tester);
  expect(find.text('Welcome back'), findsNothing);
  return container;
}
