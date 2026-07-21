// Resident golden journey 5: create a maintenance ticket and see it in the list,
// against the live seeded API (F2 DoD). Home -> Report an issue -> fill and
// submit -> the ticket appears under Maintenance.
//
// Photo capture needs an image_picker plugin absent from the F1 package set
// (docs/qa/REQUESTS.md); the ticket is created with its text (photos are
// optional in the contract) and the two-step upload path is unit-covered.
import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'resident_support.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('journey 5: resident creates a ticket and finds it in the list',
      (WidgetTester tester) async {
    final ProviderContainer container = await bootAndLogin(tester);
    addTearDown(container.dispose);

    final String title = 'Kitchen tap drip ${DateTime.now().millisecondsSinceEpoch % 100000}';

    // Task-first home: open Report an issue.
    await tester.tap(find.text('Report an issue'));
    await pumpSteps(tester);

    // Fill the title and description (category/priority default sensibly).
    final Finder fields = find.byType(TextField);
    await tester.enterText(fields.at(0), title);
    await tester.enterText(fields.at(1), 'The kitchen tap has been dripping since this morning.');
    await pumpSteps(tester, steps: 3);

    await tester.tap(find.widgetWithText(CasaButton, 'Submit'));
    // Let the live POST /tickets round-trip settle and pop back.
    for (int i = 0; i < 60 && find.text('Submit').evaluate().isNotEmpty; i++) {
      await tester.pump(const Duration(milliseconds: 250));
    }
    await pumpSteps(tester);

    // Open the Maintenance list from the More hub and find the new ticket.
    await tester.tap(find.text('More'));
    await pumpSteps(tester);
    await tester.tap(find.text('Maintenance'));
    for (int i = 0; i < 40 && find.text(title).evaluate().isEmpty; i++) {
      await tester.pump(const Duration(milliseconds: 250));
    }
    await pumpSteps(tester);

    expect(find.text(title), findsWidgets);
  });
}
