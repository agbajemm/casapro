// ConciergeController: the mocked-SSE exchange drives the state machine (user
// turn + streaming assistant turn appended from delta frames, tool activity,
// done with a deep link), and the ai_disabled / deferred paths flip to the
// connect state (never an error).
import 'dart:convert';

import 'package:casapro_app/features/concierge/data/concierge_repository.dart';
import 'package:casapro_app/features/concierge/data/sse.dart';
import 'package:casapro_app/features/concierge/models/concierge_models.dart';
import 'package:casapro_app/features/concierge/state/concierge_controller.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeConciergeRepository implements ConciergeRepository {
  _FakeConciergeRepository({required this.statusResult, this.createResult, this.frames = ''});

  final AiStatus statusResult;
  final ConversationOrStatus? createResult;
  final String frames;

  @override
  Future<AiStatus> status() async => statusResult;

  @override
  Future<ConversationOrStatus> createConversation({String surface = 'concierge'}) async =>
      createResult ?? const ConversationOrStatus(conversation: AiConversation(id: 6610, surface: 'concierge'));

  @override
  Future<List<AiConversation>> conversations({String surface = 'concierge'}) async => const <AiConversation>[];

  @override
  Future<List<ChatMessage>> history(int conversationId) async => const <ChatMessage>[];

  @override
  Stream<SseEvent> sendMessage(int conversationId, String content) =>
      parseSse(Stream<List<int>>.value(utf8.encode(frames)));
}

ProviderContainer _container(_FakeConciergeRepository repo) {
  final ProviderContainer c = ProviderContainer(
    overrides: [conciergeRepositoryProvider.overrideWithValue(repo)],
  );
  addTearDown(c.dispose);
  return c;
}

void main() {
  const AiStatus enabled = AiStatus(availability: AiAvailability.enabled);

  test('init opens a conversation when AI is enabled', () async {
    final ProviderContainer c = _container(_FakeConciergeRepository(statusResult: enabled));
    await c.read(conciergeControllerProvider.notifier).init();
    final ConciergeState s = c.read(conciergeControllerProvider);
    expect(s.phase, ConciergePhase.ready);
    expect(s.conversation?.id, 6610);
  });

  test('a send appends the user turn and streams the assistant reply with tools', () async {
    const String frames = 'event: delta\n'
        'data: {"text": "Sure, minting a code"}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "create_access_code", "status": "running"}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "create_access_code", "status": "done"}\n'
        '\n'
        'event: delta\n'
        'data: {"text": " Here it is: 480912."}\n'
        '\n'
        'event: done\n'
        'data: {"usage": {"input_tokens": 10, "output_tokens": 5}, "message_id": "am_9"}\n'
        '\n';
    final ProviderContainer c = _container(_FakeConciergeRepository(statusResult: enabled, frames: frames));
    final ConciergeController ctrl = c.read(conciergeControllerProvider.notifier);
    await ctrl.init();
    await ctrl.send('Create a one-day code');

    final ConciergeState s = c.read(conciergeControllerProvider);
    expect(s.sending, isFalse);
    expect(s.messages.length, 2);
    expect(s.messages.first.role, ChatRole.user);
    final ChatMessage assistant = s.messages.last;
    expect(assistant.role, ChatRole.assistant);
    expect(assistant.text, 'Sure, minting a code Here it is: 480912.');
    expect(assistant.streaming, isFalse);
    expect(assistant.id, 'am_9');
    expect(assistant.tools.single.status, 'done');
  });

  test('a done.deep_link is carried on the finalized assistant message', () async {
    const String frames = 'event: delta\n'
        'data: {"text": "I can take you to payment."}\n'
        '\n'
        'event: done\n'
        'data: {"message_id": "am_10", "deep_link": "/billing/invoices/8841/pay"}\n'
        '\n';
    final ProviderContainer c = _container(_FakeConciergeRepository(statusResult: enabled, frames: frames));
    final ConciergeController ctrl = c.read(conciergeControllerProvider.notifier);
    await ctrl.init();
    await ctrl.send('What do I owe?');
    expect(c.read(conciergeControllerProvider).messages.last.deepLink, '/billing/invoices/8841/pay');
  });

  test('a throttled error frame is surfaced as a send error, not a crash', () async {
    const String frames = 'event: error\n'
        'data: {"code": "throttled", "message": "Slow down a moment."}\n'
        '\n';
    final ProviderContainer c = _container(_FakeConciergeRepository(statusResult: enabled, frames: frames));
    final ConciergeController ctrl = c.read(conciergeControllerProvider.notifier);
    await ctrl.init();
    await ctrl.send('hi');
    expect(c.read(conciergeControllerProvider).sendError, 'Slow down a moment.');
  });

  test('ai_disabled status renders the connect state, never an error', () async {
    const AiStatus disabled = AiStatus(
      availability: AiAvailability.disabled,
      message: 'Connect CasaPro Intelligence to enable AI features.',
      cta: 'Connect CasaPro Intelligence',
    );
    final ProviderContainer c = _container(_FakeConciergeRepository(statusResult: disabled));
    await c.read(conciergeControllerProvider.notifier).init();
    final ConciergeState s = c.read(conciergeControllerProvider);
    expect(s.phase, ConciergePhase.disabled);
    expect(s.status.cta, 'Connect CasaPro Intelligence');
  });

  test('a deferred create response also renders the connect state', () async {
    final ProviderContainer c = _container(_FakeConciergeRepository(
      statusResult: enabled,
      createResult: const ConversationOrStatus(
        status: AiStatus(availability: AiAvailability.deferred, message: 'Queued for the overnight batch.'),
      ),
    ));
    await c.read(conciergeControllerProvider.notifier).init();
    expect(c.read(conciergeControllerProvider).phase, ConciergePhase.disabled);
  });
}
