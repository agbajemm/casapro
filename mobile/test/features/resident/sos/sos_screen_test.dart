// SosScreen state tests (Q3-MOB-001, access.md 2.6). The screen must render its
// four designed states honestly: idle (hold to send), arming (in flight), sent
// (timestamped acknowledgment) and error (the failure surfaced, not swallowed).
// A fake SosRepository stands in for the network so the flow is deterministic.
import 'dart:async';

import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/sos/sos_repository.dart';
import 'package:casapro_app/features/resident/sos/sos_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// A fake SOS repository: [raise] is fully overridden, so the [ApiClient] handed
/// to super is never exercised. A [gate] lets a test hold the in-flight state.
class _FakeSosRepo extends SosRepository {
  _FakeSosRepo()
      : super(ApiClient(
          config: ApiConfig.fromEnvironment(),
          session: () => const AnonymousSession(),
        ));

  SosResult? result;
  ApiException? error;
  Completer<SosResult>? gate;

  @override
  Future<SosResult> raise({String kind = 'panic', String? note}) {
    if (gate != null) return gate!.future;
    if (error != null) return Future<SosResult>.error(error!);
    return Future<SosResult>.value(result!);
  }
}

Widget _wrap(_FakeSosRepo repo) {
  return ProviderScope(
    overrides: [
      reduceMotionProvider.overrideWithValue(true),
      sosRepositoryProvider.overrideWithValue(repo),
    ],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: const SosScreen(),
    ),
  );
}

/// Holds past the 600ms activation threshold, then releases.
Future<void> _holdToSend(WidgetTester tester) async {
  final Finder button = find.text('Hold to send SOS');
  expect(button, findsOneWidget);
  final TestGesture gesture = await tester.startGesture(tester.getCenter(button));
  for (int i = 0; i < 8; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
  await gesture.up();
}

void main() {
  // The screen fires a heavy haptic on a successful raise. In the headless test
  // environment the platform channel has no handler, so stub it to reply null;
  // otherwise the awaited haptic never resolves and the success setState never
  // runs.
  final TestWidgetsFlutterBinding binding = TestWidgetsFlutterBinding.ensureInitialized();
  setUp(() {
    binding.defaultBinaryMessenger.setMockMethodCallHandler(
      SystemChannels.platform,
      (MethodCall call) async => null,
    );
  });
  tearDown(() {
    binding.defaultBinaryMessenger.setMockMethodCallHandler(SystemChannels.platform, null);
  });

  testWidgets('idle state offers the hold-to-send affordance and no ack',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(_FakeSosRepo()..result = _sent()));
    await tester.pump();

    expect(find.text('Raise an emergency alert'), findsOneWidget);
    expect(find.text('Hold to send SOS'), findsOneWidget);
    expect(find.text('Help is on the way'), findsNothing);
    expect(find.byType(CircularProgressIndicator), findsNothing);
  });

  testWidgets('arming state shows the in-flight indicator while the raise is pending',
      (WidgetTester tester) async {
    final _FakeSosRepo repo = _FakeSosRepo()..gate = Completer<SosResult>();
    await tester.pumpWidget(_wrap(repo));
    await tester.pump();

    await _holdToSend(tester);
    // The raise future is still pending: the screen is in its arming state.
    await tester.pump();
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
    expect(find.text('Hold to send SOS'), findsNothing);

    // Resolve the pending raise so the widget tree settles cleanly.
    repo.gate!.complete(_sent());
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    expect(find.byType(CircularProgressIndicator), findsNothing);
  });

  testWidgets('sent state shows the timestamped acknowledgment',
      (WidgetTester tester) async {
    await tester.pumpWidget(_wrap(_FakeSosRepo()..result = _sent()));
    await tester.pump();

    await _holdToSend(tester);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));

    expect(find.text('Help is on the way'), findsOneWidget);
    expect(find.byType(StatusChip), findsOneWidget);
    expect(find.textContaining('Alert sent'), findsOneWidget);
    expect(find.text('Hold to send SOS'), findsNothing);
  });

  testWidgets('error state surfaces the failure and keeps the hold affordance',
      (WidgetTester tester) async {
    final _FakeSosRepo repo = _FakeSosRepo()
      ..error = const ApiException(
        code: ApiErrorCode.serverError,
        message: 'Could not reach security. Try again.',
      );
    await tester.pumpWidget(_wrap(repo));
    await tester.pump();

    await _holdToSend(tester);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));

    expect(find.text('Could not reach security. Try again.'), findsOneWidget);
    // The ack never appears; the resident can retry via the hold control.
    expect(find.text('Help is on the way'), findsNothing);
    expect(find.text('Hold to send SOS'), findsOneWidget);
  });
}

SosResult _sent() => SosResult(
      sosId: 7701,
      status: 'raised',
      raisedAt: DateTime.utc(2026, 7, 20, 14, 12),
    );
