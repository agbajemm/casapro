// HoldToActivate arming tests (Q3-MOB-001, access.md 2.6, SYNTHESIS 2.4). The
// hold IS the deliberate affordance: a quick tap must NOT fire, only completing
// the full hold arms and fires exactly once, and reduce-motion still allows
// activation (the ring is progress, not decoration).
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/common/hold_to_activate.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

const Duration _hold = Duration(milliseconds: 600);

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
  testWidgets('a quick tap does NOT fire onActivate', (WidgetTester tester) async {
    int fired = 0;
    await tester.pumpWidget(_wrap(
      HoldToActivate(
        label: 'Hold to send SOS',
        holdDuration: _hold,
        onActivate: () => fired++,
      ),
      reduceMotion: false,
    ));

    final Finder button = find.text('Hold to send SOS');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(button));
    // Release well before the hold threshold: a tap, not a hold.
    await tester.pump(const Duration(milliseconds: 120));
    await gesture.up();
    // Let the cancel reversal run its course.
    await tester.pump(const Duration(milliseconds: 700));

    expect(fired, 0);
  });

  testWidgets('completing the hold arms and fires onActivate exactly once',
      (WidgetTester tester) async {
    int fired = 0;
    await tester.pumpWidget(_wrap(
      HoldToActivate(
        label: 'Hold to send SOS',
        holdDuration: _hold,
        onActivate: () => fired++,
      ),
      reduceMotion: false,
    ));

    final Finder button = find.text('Hold to send SOS');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(button));
    // Drive past the 600ms hold threshold.
    for (int i = 0; i < 8; i++) {
      await tester.pump(const Duration(milliseconds: 100));
    }
    expect(fired, 1);

    // Releasing after it has fired does not fire again.
    await gesture.up();
    await tester.pump(const Duration(milliseconds: 100));
    expect(fired, 1);
  });

  testWidgets('reduce motion still allows activation on a full hold',
      (WidgetTester tester) async {
    int fired = 0;
    await tester.pumpWidget(_wrap(
      HoldToActivate(
        label: 'Hold to send SOS',
        holdDuration: _hold,
        onActivate: () => fired++,
      ),
      reduceMotion: true,
    ));

    final Finder button = find.text('Hold to send SOS');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(button));
    for (int i = 0; i < 8; i++) {
      await tester.pump(const Duration(milliseconds: 100));
    }
    await gesture.up();
    await tester.pump(const Duration(milliseconds: 100));

    expect(fired, 1);
  });

  testWidgets('a disabled control never fires even on a full hold',
      (WidgetTester tester) async {
    int fired = 0;
    await tester.pumpWidget(_wrap(
      HoldToActivate(
        label: 'Hold to send SOS',
        holdDuration: _hold,
        enabled: false,
        onActivate: () => fired++,
      ),
      reduceMotion: false,
    ));

    final Finder button = find.text('Hold to send SOS');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(button));
    for (int i = 0; i < 8; i++) {
      await tester.pump(const Duration(milliseconds: 100));
    }
    await gesture.up();
    await tester.pump(const Duration(milliseconds: 100));

    expect(fired, 0);
  });
}
