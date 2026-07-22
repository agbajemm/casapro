// Expect-a-delivery flow widget tests (F6 DoD): the form renders the three drop
// preferences and the food toggle, an empty vendor is refused, and choosing
// "hand to household member" reveals the household picker fed by the occupancy
// list.
//
// Note: ResidentPage wraps the body in the AmbientField, whose drift controller
// loops by design, so `pumpAndSettle` never returns. Tests pump a fixed number of
// frames (enough for the occupancy/vendor futures to resolve) instead.
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/deliveries/deliveries_controller.dart';
import 'package:casapro_app/features/resident/deliveries/deliveries_repository.dart';
import 'package:casapro_app/features/resident/deliveries/ui/expect_delivery_screen.dart';
import 'package:casapro_app/features/resident/deliveries/vendor_models.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeRepo extends DeliveriesRepository {
  _FakeRepo()
      : super(ApiClient(config: ApiConfig.fromEnvironment(), session: () => const AnonymousSession()));

  @override
  Future<List<SavedVendor>> savedVendors() async => <SavedVendor>[];

  @override
  Future<List<ResidentOccupancy>> myOccupancies() async => <ResidentOccupancy>[
        const ResidentOccupancy(id: 90210, status: 'active', unitId: 5031, unitLabel: 'B-1204', role: 'owner'),
      ];

  @override
  Future<List<HouseholdMember>> householdMembers(int occupancyId) async => <HouseholdMember>[
        const HouseholdMember(occupancyId: 90455, name: 'Grace Udo', role: 'domestic_staff'),
      ];
}

Widget _wrap(_FakeRepo repo) {
  return ProviderScope(
    overrides: [
      deliveriesRepositoryProvider.overrideWithValue(repo),
      deliveriesUserIdProvider.overrideWithValue(42),
      reduceMotionProvider.overrideWithValue(true),
    ],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: const ExpectDeliveryScreen(),
    ),
  );
}

/// Pumps a fixed number of frames so async providers resolve without waiting on
/// the perpetual AmbientField drift (pumpAndSettle would time out).
Future<void> _pumpFrames(WidgetTester tester) async {
  for (int i = 0; i < 6; i++) {
    await tester.pump(const Duration(milliseconds: 50));
  }
}

/// A tall viewport so the whole scrolling form is laid out (the ListView would
/// otherwise virtualize the primary button below the fold out of the tree).
void _tallViewport(WidgetTester tester) {
  tester.view.physicalSize = const Size(1200, 3600);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
}

void main() {
  testWidgets('renders the drop preferences, food toggle and primary action',
      (WidgetTester tester) async {
    _tallViewport(tester);
    await tester.pumpWidget(_wrap(_FakeRepo()));
    await _pumpFrames(tester);

    expect(find.text('Leave at gate'), findsOneWidget);
    expect(find.text('Call me'), findsOneWidget);
    expect(find.text('Hand to household member'), findsWidgets);
    expect(find.text('Food or perishable'), findsOneWidget);
    expect(find.text('Get delivery code'), findsOneWidget);
  });

  testWidgets('an empty vendor is refused with an honest message', (WidgetTester tester) async {
    _tallViewport(tester);
    await tester.pumpWidget(_wrap(_FakeRepo()));
    await _pumpFrames(tester);

    await tester.tap(find.text('Get delivery code'));
    await _pumpFrames(tester);
    expect(find.text('Add a vendor or courier name.'), findsOneWidget);
  });

  testWidgets('choosing hand-to-household reveals the occupancy picker',
      (WidgetTester tester) async {
    _tallViewport(tester);
    await tester.pumpWidget(_wrap(_FakeRepo()));
    await _pumpFrames(tester);

    // Tap the "Hand to household member" preference row.
    await tester.tap(find.text('Hand to household member').first);
    await _pumpFrames(tester);

    // The named household member from the occupancy list is offered.
    expect(find.text('Grace Udo'), findsOneWidget);
  });

  testWidgets('hand-to-household without a chosen member is refused',
      (WidgetTester tester) async {
    _tallViewport(tester);
    await tester.pumpWidget(_wrap(_FakeRepo()));
    await _pumpFrames(tester);

    await tester.enterText(find.byType(TextField).first, 'Chowdeck');
    await tester.tap(find.text('Hand to household member').first);
    await _pumpFrames(tester);
    await tester.tap(find.text('Get delivery code'));
    await _pumpFrames(tester);
    expect(find.text('Choose which household member should receive it.'), findsOneWidget);
  });
}
