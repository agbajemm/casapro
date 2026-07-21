// Resident golden journey 4: mint a visitor gate code end to end, against the
// live seeded API (F2 DoD). Home -> Invite a guest -> Mint code -> confirm ->
// the signature digit-mint result with a 6-digit code.
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/access/widgets/code_mint.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'resident_support.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('journey 4: resident mints a visitor code end to end', (WidgetTester tester) async {
    final ProviderContainer container = await bootAndLogin(tester);
    addTearDown(container.dispose);

    // Task-first home: open Invite a guest.
    await tester.tap(find.text('Invite a guest'));
    await pumpSteps(tester);
    expect(find.text('Mint code'), findsOneWidget);

    // Mint the code (defaults are a single-use code valid for a few hours).
    await tester.tap(find.widgetWithText(CasaButton, 'Mint code'));
    await pumpSteps(tester);

    // Confirmation step (access action) -> confirm.
    expect(find.text('Mint a gate code'), findsOneWidget);
    await tester.tap(find.widgetWithText(CasaButton, 'Mint code').last);

    // Let the live POST /access-codes round-trip settle.
    for (int i = 0; i < 60 && find.byType(CodeMintDisplay).evaluate().isEmpty; i++) {
      await tester.pump(const Duration(milliseconds: 250));
    }
    await pumpSteps(tester);

    // The signature mint result shows a six-digit code.
    expect(find.byType(CodeMintDisplay), findsOneWidget);
    expect(find.text('Code minted'), findsOneWidget);
  });
}
