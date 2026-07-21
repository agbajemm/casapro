// ConciergeScreen: renders the ai_disabled connect state and streams a reply
// into a bubble with tool activity and a deep-link action. The reduce-motion
// collapse of the streaming caret is covered deterministically in caret_test.dart
// (the caret widget in isolation, without the screen's repeating spinner/ambient
// animations that flake under the test clock).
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

class _FakeRepo implements ConciergeRepository {
  _FakeRepo({required this.statusResult, this.frames = ''});

  final AiStatus statusResult;
  final String frames;

  @override
  Future<AiStatus> status() async => statusResult;

  @override
  Future<ConversationOrStatus> createConversation({String surface = 'concierge'}) async =>
      const ConversationOrStatus(conversation: AiConversation(id: 1, surface: 'concierge'));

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

Future<void> _settle(WidgetTester tester, {int steps = 8}) async {
  for (int i = 0; i < steps; i++) {
    await tester.pump(const Duration(milliseconds: 60));
  }
}

void main() {
  const AiStatus enabled = AiStatus(availability: AiAvailability.enabled);

  testWidgets('renders the Connect CasaPro Intelligence state when AI is disabled', (tester) async {
    const AiStatus disabled = AiStatus(
      availability: AiAvailability.disabled,
      message: 'Connect CasaPro Intelligence to enable AI features.',
      cta: 'Connect CasaPro Intelligence',
    );
    await tester.pumpWidget(_harness(_FakeRepo(statusResult: disabled)));
    await _settle(tester);
    expect(find.text('Connect CasaPro Intelligence'), findsOneWidget);
    // No composer send button in the disabled state.
    expect(find.byIcon(Icons.arrow_upward), findsNothing);
  });

  testWidgets('streams a reply into a bubble with tool activity and a deep-link action', (tester) async {
    const String frames = 'event: delta\n'
        'data: {"text": "You owe 120,000 naira."}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "get_my_balance", "status": "done"}\n'
        '\n'
        'event: done\n'
        'data: {"message_id": "am_5", "deep_link": "/billing/invoices/8841/pay"}\n'
        '\n';
    await tester.pumpWidget(_harness(_FakeRepo(statusResult: enabled, frames: frames)));
    await _settle(tester);

    await tester.enterText(find.byType(TextField), 'What do I owe?');
    await tester.tap(find.byIcon(Icons.arrow_upward));
    await _settle(tester);

    // User turn and streamed assistant text.
    expect(find.text('What do I owe?'), findsOneWidget);
    expect(find.text('You owe 120,000 naira.'), findsOneWidget);
    // Coarse tool activity (name shown, underscores humanised).
    expect(find.textContaining('get my balance'), findsOneWidget);
    // Deep-link action routed through the F1 router table (not executed in chat).
    expect(find.text('Go to payment'), findsOneWidget);
  });
}
