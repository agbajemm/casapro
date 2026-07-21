// Reduced-motion collapse (DoD): the concierge streaming caret blinks only when
// motion is allowed and collapses to a static glyph under reduce-motion. Tested
// on the caret widget in isolation so it is deterministic (no repeating spinner /
// ambient animation from the full screen).
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/concierge/ui/concierge_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _wrap(Widget child) {
  return MaterialApp(
    theme: buildCasaTheme(CasaThemeMode.dark),
    home: Scaffold(body: Center(child: child)),
  );
}

void main() {
  testWidgets('collapses to a static glyph under reduce-motion (no blink)', (tester) async {
    await tester.pumpWidget(_wrap(const ConciergeCaret(reduceMotion: true)));
    await tester.pump();
    expect(find.text('▍'), findsOneWidget);
    expect(find.byKey(caretBlinkKey), findsNothing);
  });

  testWidgets('blinks (keyed FadeTransition) when motion is allowed', (tester) async {
    await tester.pumpWidget(_wrap(const ConciergeCaret(reduceMotion: false)));
    await tester.pump();
    expect(find.text('▍'), findsOneWidget);
    expect(find.byKey(caretBlinkKey), findsOneWidget);
  });
}
