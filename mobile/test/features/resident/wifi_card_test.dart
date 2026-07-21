// WifiCard reveal-on-hold tests (F2 DoD, wifi.md 3.4, SECURITY.md F-mobile 10):
// no plaintext password is shown before a successful reveal; the reveal-on-hold
// affordance is present; holding fires the reveal and shows the password.
import 'package:casapro_app/api/models/wifi_card.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/wifi/widgets/wifi_card_view.dart';
import 'package:casapro_app/features/resident/wifi/wifi_repository.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

WifiCard _card() => const WifiCard(
      networkId: 611,
      ssid: 'PearlB-1204',
      scope: 'unit',
      securityType: 'WPA2',
      hasPassword: true,
      wifiQr: 'WIFI:T:WPA;S:PearlB-1204;P:;;',
      credentialId: 9001,
      canReveal: true,
    );

Widget _wrap(Widget child) {
  return ProviderScope(
    overrides: [reduceMotionProvider.overrideWithValue(true)],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: Scaffold(body: SingleChildScrollView(child: child)),
    ),
  );
}

void main() {
  testWidgets('shows SSID and the reveal-on-hold control, no plaintext before reveal',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(WifiCardView(
      card: _card(),
      onReveal: (int id) async =>
          const WifiReveal(credentialId: 9001, ssid: 'PearlB-1204', password: 'coral-canopy-19', wifiQrFull: 'x'),
    )));
    await tester.pump();

    expect(find.text('PearlB-1204'), findsOneWidget);
    expect(find.text('Hold to reveal password'), findsOneWidget);
    // No plaintext is shown or cached before a successful reveal.
    expect(find.text('coral-canopy-19'), findsNothing);
  });

  testWidgets('holding the control reveals the plaintext password',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(WifiCardView(
      card: _card(),
      onReveal: (int id) async => const WifiReveal(
        credentialId: 9001,
        ssid: 'PearlB-1204',
        password: 'coral-canopy-19',
        wifiQrFull: 'WIFI:T:WPA;S:PearlB-1204;P:coral-canopy-19;;',
      ),
    )));
    await tester.pump();

    final Finder hold = find.text('Hold to reveal password');
    final TestGesture gesture = await tester.startGesture(tester.getCenter(hold));
    // Hold past the activation threshold (signature ~600ms).
    for (int i = 0; i < 8; i++) {
      await tester.pump(const Duration(milliseconds: 100));
    }
    await gesture.up();
    // Let the async reveal resolve and rebuild.
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));

    // The password renders in a SelectableText (find.text matches Text only).
    expect(
      find.byWidgetPredicate((Widget w) => w is SelectableText && w.data == 'coral-canopy-19'),
      findsOneWidget,
    );
  });
}
