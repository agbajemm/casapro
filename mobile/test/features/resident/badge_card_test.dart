// BadgeCard state tests (F2 DoD): the ACTIVE colour-flooded verdict, the honest
// offline "last valid as of" stamp on a stale cached badge, liveness suppression
// once stale, and the revoked verdict.
import 'package:casapro_app/api/models/badge.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/badge/widgets/badge_card.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

BadgeData _badge({
  String status = 'ACTIVE',
  bool liveness = true,
  DateTime? generatedAt,
  int ttlSeconds = 86400,
}) {
  return BadgeData(
    badgeId: 4402,
    occupancyId: 90210,
    name: 'Ada Obi',
    firstName: 'Ada',
    role: 'tenant',
    status: status,
    token: 'bdg_7f3a2c',
    verifyUrl: 'https://casaproos.com/v/bdg_7f3a2c',
    unit: const BadgeUnit(id: 5031, label: 'B-1204'),
    estate: const BadgeEstate(id: 42, name: 'Harbor Point Residences'),
    generatedAt: generatedAt ?? DateTime.utc(2026, 7, 20, 14),
    ttlSeconds: ttlSeconds,
    liveness: liveness,
  );
}

Widget _wrap(Widget child, {bool reduceMotion = true}) {
  return ProviderScope(
    overrides: [reduceMotionProvider.overrideWithValue(reduceMotion)],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: Scaffold(body: SingleChildScrollView(child: child)),
    ),
  );
}

void main() {
  testWidgets('ACTIVE badge shows the colour-flooded verdict with icon and word',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(BadgeCard(badge: _badge(), now: DateTime.utc(2026, 7, 20, 15))));
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('Ada Obi'), findsOneWidget);
    // Verdict is colour PLUS icon PLUS word, never colour alone.
    expect(find.text('ACTIVE'), findsOneWidget);
    expect(find.byIcon(Icons.check_circle_outline), findsOneWidget);
  });

  testWidgets('fresh active badge runs the liveness shimmer',
      (WidgetTester tester) async {
    // Force motion ON so liveness may run (still a fresh, active badge).
    await tester.pumpWidget(_wrap(
      BadgeCard(badge: _badge(), now: DateTime.utc(2026, 7, 20, 15)),
      reduceMotion: false,
    ));
    await tester.pump(const Duration(milliseconds: 100));
    expect(find.byKey(const Key('badge-liveness')), findsOneWidget);
    // Let the repeating controller tick, then leave (disposed at test end).
    await tester.pump(const Duration(seconds: 1));
  });

  testWidgets('stale cached badge is stamped and suppresses liveness',
      (WidgetTester tester) async {
    // generated 20 Jul 14:00, ttl 1h, now 20 Jul 16:00 -> stale.
    await tester.pumpWidget(_wrap(
      BadgeCard(
        badge: _badge(generatedAt: DateTime.utc(2026, 7, 20, 14), ttlSeconds: 3600),
        fromCache: true,
        now: DateTime.utc(2026, 7, 20, 16),
      ),
      reduceMotion: false,
    ));
    await tester.pump(const Duration(milliseconds: 100));

    // Honest "last valid as of" stamp is present.
    expect(find.textContaining('Last valid as of'), findsOneWidget);
    // Liveness must NEVER run on a stale badge (it cannot imply freshness).
    expect(find.byKey(const Key('badge-liveness')), findsNothing);
  });

  testWidgets('revoked badge shows the negative verdict', (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(
      BadgeCard(badge: _badge(status: 'REVOKED'), now: DateTime.utc(2026, 7, 20, 15)),
    ));
    await tester.pump(const Duration(milliseconds: 100));
    expect(find.text('REVOKED'), findsOneWidget);
    expect(find.byIcon(Icons.cancel_outlined), findsOneWidget);
    expect(find.byKey(const Key('badge-liveness')), findsNothing);
  });
}
