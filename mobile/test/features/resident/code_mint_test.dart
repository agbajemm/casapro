// Code-mint animation tests (F2 DoD, SYNTHESIS 2.3 R2): the six digits render,
// the full code appears at once under reduce motion, and the staggered mint
// completes and reports done.
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/access/widgets/code_mint.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _wrap(Widget child, {required bool reduceMotion}) {
  return ProviderScope(
    overrides: [reduceMotionProvider.overrideWithValue(reduceMotion)],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: Scaffold(body: Center(child: child)),
    ),
  );
}

void main() {
  testWidgets('renders all six digits and completes at once under reduce motion',
      (WidgetTester tester) async {
    bool done = false;
    await tester.pumpWidget(_wrap(
      CodeMintDisplay(code: '482913', onCompleted: () => done = true),
      reduceMotion: true,
    ));
    await tester.pump();
    for (final String d in <String>['4', '8', '2', '9', '1', '3']) {
      expect(find.text(d), findsOneWidget);
    }
    expect(done, isTrue);
  });

  testWidgets('staggered mint reveals all digits and reports done',
      (WidgetTester tester) async {
    bool done = false;
    await tester.pumpWidget(_wrap(
      CodeMintDisplay(code: '482913', onCompleted: () => done = true),
      reduceMotion: false,
    ));
    // Drive the ~700ms staggered animation to completion.
    for (int i = 0; i < 12; i++) {
      await tester.pump(const Duration(milliseconds: 90));
    }
    for (final String d in <String>['4', '8', '2', '9', '1', '3']) {
      expect(find.text(d), findsOneWidget);
    }
    expect(done, isTrue);
  });
}
