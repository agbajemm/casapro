// Welcome pack layout tests (DoD): the stacked screen renders the STAYER badge,
// the gate code with visible expiry, the WiFi card with reveal-on-hold, and the
// house-rules action; the checkout state renders the designed end-of-stay screen
// with an expired credential. reduce-motion is forced so the ambient / skeleton
// loops freeze and pumps are deterministic.
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/stayer/data/stay_repository.dart';
import 'package:casapro_app/features/stayer/models/stay_models.dart';
import 'package:casapro_app/features/stayer/state/stay_controller.dart';
import 'package:casapro_app/features/stayer/ui/stayer_welcome_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeStayRepository implements StayRepository {
  _FakeStayRepository(this._session);

  final StaySession _session;

  @override
  Future<StaySession> session(int bookingId) async => _session;

  @override
  Future<HouseRules> houseRules(int bookingId) async =>
      const HouseRules(version: 1, text: 'No parties. Quiet hours 22:00 to 07:00.');

  @override
  Future<HouseRulesAcceptance> acceptHouseRules(int bookingId, {required String signatureName}) async =>
      HouseRulesAcceptance(acceptedAt: DateTime.utc(2026, 8, 4, 15, 10), version: 1);

  @override
  Future<WifiReveal> revealWifi({required int credentialId}) async =>
      const WifiReveal(password: 'coral-canopy-19', wifiQrFull: 'WIFI:T:WPA;S:X;P:coral-canopy-19;;');
}

StaySession _checkedIn() => StaySession.fromJson(<String, dynamic>{
      'booking_id': 5501,
      'status': 'checked_in',
      'check_in': '2026-08-04',
      'check_out': '2026-08-07',
      'verification_state': 'verified',
      'steps': <String, dynamic>{'identity': 'done', 'house_rules': 'required'},
      'provisioning': <String, dynamic>{
        'badge': <String, dynamic>{
          'type': 'STAYER',
          'name': 'Lola Shittu',
          'unit_label': 'A-7B',
          'estate': 'Harbor Point Residences',
          'verify_url': 'https://casaproos.com/v/b_9fA2',
          'expires_at': '2026-08-07T12:00:00Z',
        },
        'gate_code': <String, dynamic>{
          'code': '480912',
          'qr_token': 'g_7kQ',
          'window_start': '2026-08-04T12:00:00Z',
          'window_end': '2026-08-07T12:00:00Z',
        },
        'wifi_card': <String, dynamic>{
          'ssid': 'Harbor-Guest',
          'reveal_token': 'w_31',
          'credential_id': 9001,
          'wifi_qr': 'WIFI:T:WPA;S:Harbor-Guest;P:REVEAL;;',
          'expires_at': '2026-08-07T12:00:00Z',
        },
        'welcome_pack': <String, dynamic>{
          'checkin_instructions_html': '<p>Self check-in at the lobby kiosk.</p>',
          'support_phone': '+2348090000000',
          'house_rules_ack_required': true,
          'amenities': <String>['Pool', 'Gym'],
        },
      },
    });

Widget _harness(StayRepository repo) {
  return ProviderScope(
    overrides: [
      stayRepositoryProvider.overrideWithValue(repo),
      reduceMotionProvider.overrideWithValue(true),
    ],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: const StayerWelcomeScreen(bookingId: 5501),
    ),
  );
}

Future<void> _settle(WidgetTester tester) async {
  for (int i = 0; i < 6; i++) {
    await tester.pump(const Duration(milliseconds: 60));
  }
}

/// A tall viewport so the whole stacked welcome pack lays out (the ListView
/// lazily builds only what fits, and the WiFi card sits below the fold at the
/// default 800x600 test size).
void _tallView(WidgetTester tester) {
  tester.view.physicalSize = const Size(1000, 3200);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
}

void main() {
  testWidgets('renders the full welcome pack with the STAYER badge, gate code and WiFi', (tester) async {
    _tallView(tester);
    await tester.pumpWidget(_harness(_FakeStayRepository(_checkedIn())));
    await _settle(tester);

    expect(find.text('STAYER'), findsOneWidget);
    expect(find.text('Lola Shittu'), findsOneWidget);
    // Gate code is shown grouped and big.
    expect(find.text('480 912'), findsOneWidget);
    // WiFi network and reveal-on-hold affordance.
    expect(find.text('Harbor-Guest'), findsOneWidget);
    expect(find.text('Hold to reveal'), findsOneWidget);
    // House-rules action.
    expect(find.text('Read and accept'), findsOneWidget);
  });

  testWidgets('every credential shows a visible expiry', (tester) async {
    _tallView(tester);
    await tester.pumpWidget(_harness(_FakeStayRepository(_checkedIn())));
    await _settle(tester);
    // Badge, gate code and WiFi each carry a "Valid until ..." chip.
    expect(find.textContaining('Valid until'), findsWidgets);
  });

  testWidgets('checkout renders the designed end-of-stay screen with an expired credential', (tester) async {
    final StaySession out = StaySession.fromJson(<String, dynamic>{
      'booking_id': 5501,
      'status': 'checked_out',
      'check_in': '2026-08-04',
      'check_out': '2026-08-07',
      'provisioning': null,
    });
    await tester.pumpWidget(_harness(_FakeStayRepository(out)));
    await _settle(tester);

    expect(find.text('Checked out'), findsOneWidget);
    expect(find.text('Expired'), findsOneWidget);
    // No live gate code on a checked-out booking.
    expect(find.text('480 912'), findsNothing);
  });

  testWidgets('reveal-on-hold shows the password while held and hides it on release', (tester) async {
    _tallView(tester);
    await tester.pumpWidget(_harness(_FakeStayRepository(_checkedIn())));
    await _settle(tester);

    expect(find.text('coral-canopy-19'), findsNothing);
    final Finder hold = find.text('Hold to reveal');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(hold));
    await tester.pump(const Duration(milliseconds: 600)); // long-press threshold
    await _settle(tester);
    expect(find.text('coral-canopy-19'), findsOneWidget);

    await gesture.up();
    await _settle(tester);
    expect(find.text('coral-canopy-19'), findsNothing);
  });
}
