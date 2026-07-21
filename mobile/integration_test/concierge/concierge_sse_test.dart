// Concierge integration test (DoD): a mocked SSE stream drives the full screen
// through the real parser and controller. It covers the delta / tool / done
// frames driving the UI (streamed text, tool activity, and a deep-link action)
// and the ai_disabled path. No live ANTHROPIC key is required: the server returns
// ai_disabled without one, and this test injects canned frames for the enabled
// path, so it runs deterministically on any device.
import 'dart:convert';

import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/concierge/data/concierge_repository.dart';
import 'package:casapro_app/features/concierge/data/sse.dart';
import 'package:casapro_app/features/concierge/models/concierge_models.dart';
import 'package:casapro_app/features/concierge/state/concierge_controller.dart';
import 'package:casapro_app/features/concierge/ui/concierge_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

class _FakeRepo implements ConciergeRepository {
  _FakeRepo({required this.statusResult, this.frames = ''});

  final AiStatus statusResult;
  final String frames;

  @override
  Future<AiStatus> status() async => statusResult;

  @override
  Future<ConversationOrStatus> createConversation({String surface = 'concierge'}) async =>
      const ConversationOrStatus(conversation: AiConversation(id: 6610, surface: 'concierge'));

  @override
  Future<List<AiConversation>> conversations({String surface = 'concierge'}) async => const <AiConversation>[];

  @override
  Future<List<ChatMessage>> history(int conversationId) async => const <ChatMessage>[];

  @override
  Stream<SseEvent> sendMessage(int conversationId, String content) =>
      parseSse(Stream<List<int>>.value(utf8.encode(frames)));
}

Widget _harness(ConciergeRepository repo) {
  return ProviderScope(
    overrides: [
      conciergeRepositoryProvider.overrideWithValue(repo),
      reduceMotionProvider.overrideWithValue(true),
    ],
    child: MaterialApp(
      theme: buildCasaTheme(CasaThemeMode.dark),
      home: const ConciergeScreen(),
    ),
  );
}

Future<void> _settle(WidgetTester tester, {int steps = 10}) async {
  for (int i = 0; i < steps; i++) {
    await tester.pump(const Duration(milliseconds: 60));
  }
}

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('mocked SSE: delta, tool and done frames drive the concierge UI', (tester) async {
    const String frames = 'event: delta\n'
        'data: {"text": "You owe 120,000 naira in service charge."}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "get_my_balance", "status": "running"}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "get_my_balance", "status": "done"}\n'
        '\n'
        'event: done\n'
        'data: {"usage": {"input_tokens": 900, "output_tokens": 64}, "message_id": "am_5610", "deep_link": "/billing/invoices/8841/pay"}\n'
        '\n';

    await tester.pumpWidget(_harness(_FakeRepo(
      statusResult: const AiStatus(availability: AiAvailability.enabled),
      frames: frames,
    )));
    await _settle(tester);

    await tester.enterText(find.byType(TextField), 'What do I owe?');
    await tester.tap(find.byIcon(Icons.arrow_upward));
    await _settle(tester);

    expect(find.text('What do I owe?'), findsOneWidget);
    expect(find.text('You owe 120,000 naira in service charge.'), findsOneWidget);
    expect(find.textContaining('get my balance'), findsOneWidget);
    // Money-moving intent routes through the F1 router table, not executed here.
    expect(find.text('Go to payment'), findsOneWidget);
  });

  testWidgets('mocked ai_disabled: the Connect state renders, not an error', (tester) async {
    await tester.pumpWidget(_harness(_FakeRepo(
      statusResult: const AiStatus(
        availability: AiAvailability.disabled,
        message: 'Connect CasaPro Intelligence to enable AI features.',
        cta: 'Connect CasaPro Intelligence',
      ),
    )));
    await _settle(tester);

    expect(find.text('Connect CasaPro Intelligence'), findsOneWidget);
    expect(find.byIcon(Icons.arrow_upward), findsNothing);
  });
}
