import 'dart:async';

import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/envelope.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/core/offline/offline_cache.dart' show Stamped;
import 'package:casapro_app/features/messaging/data/message_cache.dart';
import 'package:casapro_app/features/messaging/data/messaging_repository.dart';
import 'package:casapro_app/features/messaging/models/channel.dart';
import 'package:casapro_app/features/messaging/models/message.dart';
import 'package:casapro_app/features/messaging/models/results.dart';
import 'package:casapro_app/features/messaging/state/chat_controller.dart';
import 'package:casapro_app/features/messaging/state/messaging_providers.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// A fake repository: all network methods overridden. The [ApiClient] handed to
/// super is never exercised.
class _FakeRepo extends MessagingRepository {
  _FakeRepo()
      : super(ApiClient(config: ApiConfig.fromEnvironment(), session: () => const AnonymousSession()));

  Channel channelDetail = const Channel(id: 1, type: ChannelType.estate, name: 'General', official: true);
  List<Message> historyPage = <Message>[];
  ApiException? channelError;
  Completer<SendResult>? sendCompleter;
  SendResult? sendResult;

  @override
  Future<Channel> channel(int channelId) async {
    if (channelError != null) throw channelError!;
    return channelDetail;
  }

  @override
  Future<ApiListResponse<Message>> history(int channelId, {String? cursor}) async {
    if (channelError != null) throw channelError!;
    return ApiListResponse<Message>(data: historyPage);
  }

  @override
  Future<List<Message>> delta(int channelId, {required int afterId}) async => <Message>[];

  @override
  Future<void> advanceRead(int channelId, {required int lastReadMessageId}) async {}

  @override
  Future<SendResult> send(
    int channelId, {
    required String body,
    required String idempotencyKey,
    int? replyToId,
    List<int> mentionUserIds = const <int>[],
    bool everyone = false,
    List<String> attachmentTokens = const <String>[],
  }) {
    if (sendCompleter != null) return sendCompleter!.future;
    return Future<SendResult>.value(sendResult);
  }
}

Message _confirmed(int id, String body) => Message(
      id: id,
      sender: const MessageSender(userId: 5, name: 'Chidinma Eze'),
      body: body,
      createdAt: DateTime.utc(2026, 7, 21, 14),
    );

ProviderContainer _container(_FakeRepo repo, {MessageCache? cache}) {
  final ProviderContainer container = ProviderContainer(
    overrides: [
      messagingRepositoryProvider.overrideWithValue(repo),
      messageCacheProvider.overrideWithValue(cache ?? InMemoryMessageCache()),
      currentUserIdProvider.overrideWithValue(5),
      currentSenderProvider.overrideWithValue(const MessageSender(userId: 5, name: 'Chidinma Eze')),
    ],
  );
  addTearDown(container.dispose);
  return container;
}

void main() {
  group('ChatController optimistic send', () {
    test('renders a pending bubble then reconciles to the server echo', () async {
      final _FakeRepo repo = _FakeRepo();
      repo.sendCompleter = Completer<SendResult>();
      final ProviderContainer container = _container(repo);
      final ChatController c = container.read(chatControllerProvider(1).notifier);

      await c.open();
      expect(container.read(chatControllerProvider(1)).messages, isEmpty);

      final Future<void> sending = c.send(body: 'Hello there');
      await Future<void>.delayed(Duration.zero);

      // A pending bubble is shown immediately (optimistic).
      final ChatState mid = container.read(chatControllerProvider(1));
      expect(mid.messages.length, 1);
      expect(mid.messages.single.isPending, isTrue);
      expect(mid.messages.single.body, 'Hello there');

      // The server echo reconciles it: pending is replaced by the confirmed row.
      repo.sendCompleter!.complete(SendResult(message: _confirmed(5001, 'Hello there')));
      await sending;

      final ChatState done = container.read(chatControllerProvider(1));
      expect(done.messages.length, 1);
      expect(done.messages.single.isPending, isFalse);
      expect(done.messages.single.id, 5001);
    });

    test('a failed send marks the bubble retriable, then retry reuses the flow', () async {
      final _FakeRepo repo = _FakeRepo();
      repo.sendCompleter = Completer<SendResult>();
      final ProviderContainer container = _container(repo);
      final ChatController c = container.read(chatControllerProvider(1).notifier);
      await c.open();

      final Future<void> sending = c.send(body: 'Flaky');
      await Future<void>.delayed(Duration.zero);
      repo.sendCompleter!.completeError(
        const ApiException(code: ApiErrorCode.offline, message: 'offline'),
      );
      await sending;

      final ChatState failed = container.read(chatControllerProvider(1));
      expect(failed.messages.single.isFailed, isTrue);

      // Retry with a success this time.
      repo.sendCompleter = null;
      repo.sendResult = SendResult(message: _confirmed(5002, 'Flaky'));
      await c.retry(failed.messages.single);

      final ChatState ok = container.read(chatControllerProvider(1));
      expect(ok.messages.single.isFailed, isFalse);
      expect(ok.messages.single.id, 5002);
    });

    test('dropped mentions are surfaced to the sender', () async {
      final _FakeRepo repo = _FakeRepo();
      repo.sendResult = SendResult(message: _confirmed(5003, 'Hi'), droppedMentions: <int>[99]);
      final ProviderContainer container = _container(repo);
      final ChatController c = container.read(chatControllerProvider(1).notifier);
      await c.open();
      await c.send(body: 'Hi @[99]');
      expect(container.read(chatControllerProvider(1)).droppedMentionNames, isNotEmpty);
    });
  });

  group('ChatController boundaries', () {
    test('a non-member 403 latches the denied boundary and does not retry', () async {
      final _FakeRepo repo = _FakeRepo()
        ..channelError = const ApiException(code: ApiErrorCode.forbidden, message: 'forbidden');
      final ProviderContainer container = _container(repo);
      final ChatController c = container.read(chatControllerProvider(1).notifier);

      await c.open();
      final ChatState s = container.read(chatControllerProvider(1));
      expect(s.denied, isTrue);
      expect(s.messages, isEmpty);

      // A poll while denied is a no-op (no retry storm).
      await c.pollDelta();
      expect(container.read(chatControllerProvider(1)).denied, isTrue);
    });

    test('offline open falls back to the read-only cache with its stamp', () async {
      final InMemoryMessageCache cache = InMemoryMessageCache();
      await cache.write(5, 1, <Message>[_confirmed(10, 'Cached hello')],
          at: DateTime.utc(2026, 7, 21, 9));
      final _FakeRepo repo = _FakeRepo()
        ..channelError = const ApiException(code: ApiErrorCode.offline, message: 'offline');
      final ProviderContainer container = _container(repo, cache: cache);
      final ChatController c = container.read(chatControllerProvider(1).notifier);

      await c.open();
      final ChatState s = container.read(chatControllerProvider(1));
      expect(s.fromCache, isTrue);
      expect(s.error, ApiErrorCode.offline);
      expect(s.messages.single.body, 'Cached hello');
      expect(s.lastSyncedAt, DateTime.utc(2026, 7, 21, 9));
    });
  });

  group('MessageCache', () {
    test('caps the offline set at 50 messages per channel, newest kept', () async {
      final InMemoryMessageCache cache = InMemoryMessageCache();
      final List<Message> many = <Message>[for (int i = 1; i <= 70; i++) _confirmed(i, 'm$i')];
      await cache.write(5, 1, many);
      final Stamped<List<Message>>? read = await cache.read(5, 1);
      expect(read, isNotNull);
      expect(read!.value.length, 50);
      expect(read.value.first.id, 21);
      expect(read.value.last.id, 70);
    });
  });
}
