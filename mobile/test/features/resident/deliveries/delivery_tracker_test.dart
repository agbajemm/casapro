// DeliveryStatusTracker widget tests (F6 DoD; SYNTHESIS 2.3): the four lifecycle
// stages render, reached steps are marked, the food priority accent shows, and
// under reduced motion the advance collapses to a settled fade (no perpetual
// pulse), so pumpAndSettle completes.
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/deliveries/delivery_models.dart';
import 'package:casapro_app/features/resident/deliveries/ui/widgets/delivery_status_tracker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _wrap(Widget child, {required bool reduceMotion}) {
  return ProviderScope(
    overrides: [reduceMotionProvider.overrideWithValue(reduceMotion)],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: Scaffold(body: SingleChildScrollView(child: child)),
    ),
  );
}

void main() {
  testWidgets('renders all four lifecycle stages', (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      const DeliveryStatusTracker(current: TrackerStage.custody),
      reduceMotion: true,
    ));
    await tester.pumpAndSettle();
    expect(find.text('Expected'), findsOneWidget);
    expect(find.text('Arrived at gate'), findsOneWidget);
    expect(find.text('In custody'), findsOneWidget);
    expect(find.text('Collected'), findsOneWidget);
  });

  testWidgets('under reduced motion the tracker settles (no perpetual pulse)',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      const DeliveryStatusTracker(current: TrackerStage.arrived),
      reduceMotion: true,
    ));
    // If the liveness pulse were still looping this would time out.
    await tester.pumpAndSettle();
    expect(find.text('Delivery status'), findsOneWidget);
  });

  testWidgets('food priority shows the amber priority chip', (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      const DeliveryStatusTracker(current: TrackerStage.arrived, priority: true),
      reduceMotion: true,
    ));
    await tester.pumpAndSettle();
    expect(find.text('Priority: food'), findsOneWidget);
  });

  testWidgets('renders per-step time and actor from the events', (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      const DeliveryStatusTracker(
        current: TrackerStage.custody,
        steps: <DeliveryStep>[
          DeliveryStep(stage: TrackerStage.arrived, time: '17:05', actor: 'Guard J'),
        ],
      ),
      reduceMotion: true,
    ));
    await tester.pumpAndSettle();
    expect(find.text('17:05'), findsOneWidget);
    expect(find.text('by Guard J'), findsOneWidget);
  });

  testWidgets('non-reduced motion still renders every stage label', (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      const DeliveryStatusTracker(current: TrackerStage.arrived),
      reduceMotion: false,
    ));
    // Do not settle (the active-step pulse loops by design); pump a few frames.
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 320));
    expect(find.text('Arrived at gate'), findsOneWidget);
    expect(find.text('Collected'), findsOneWidget);
  });

  test('deliveryStepsFrom derives stage times from the events trail', () {
    final Delivery d = Delivery.fromJson(<String, dynamic>{
      'id': 1,
      'status': 'in_custody',
      'delivery_events': <Map<String, dynamic>>[
        <String, dynamic>{
          'type': 'delivery.arrived',
          'actor': <String, dynamic>{'name': 'Guard J'},
          'created_at': '2026-07-21T17:05:00Z',
        },
      ],
    });
    final List<DeliveryStep> steps = deliveryStepsFrom(d, (_) => '17:05');
    final DeliveryStep arrived = steps.firstWhere((DeliveryStep s) => s.stage == TrackerStage.arrived);
    expect(arrived.actor, 'Guard J');
    expect(arrived.time, '17:05');
  });
}
