// Proves a messaging deep link resolves through a composed go_router to the
// correct ChatScreen (the F5-merge target of messagingRoutes()). The live half
// of "mention notify" (the notification carrying this deep link) is covered by
// integration_test/messaging/mention_notify_test.dart.
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/envelope.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/messaging/data/message_cache.dart';
import 'package:casapro_app/features/messaging/data/messaging_repository.dart';
import 'package:casapro_app/features/messaging/messaging_routes.dart';
import 'package:casapro_app/features/messaging/models/channel.dart';
import 'package:casapro_app/features/messaging/models/message.dart';
import 'package:casapro_app/features/messaging/state/messaging_providers.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

class _StubRepo extends MessagingRepository {
  _StubRepo()
      : super(ApiClient(config: ApiConfig.fromEnvironment(), session: () => const AnonymousSession()));

  @override
  Future<Channel> channel(int channelId) async =>
      Channel(id: channelId, type: ChannelType.estate, name: 'General', official: true);

  @override
  Future<ApiListResponse<Message>> history(int channelId, {String? cursor}) async =>
      const ApiListResponse<Message>(data: <Message>[]);

  @override
  Future<List<Message>> delta(int channelId, {required int afterId}) async => <Message>[];

  @override
  Future<void> advanceRead(int channelId, {required int lastReadMessageId}) async {}

  @override
  Future<List<ChannelMember>> searchMembers(int channelId, {required String search}) async =>
      <ChannelMember>[];
}

void main() {
  Future<void> settle(WidgetTester tester, {int steps = 8}) async {
    for (int i = 0; i < steps; i++) {
      await tester.pump(const Duration(milliseconds: 120));
    }
  }

  testWidgets('a mention deep link routes to the correct ChatScreen through the router',
      (WidgetTester tester) async {
    // The link the live API emits for a mention (verified against the seeds).
    const String deepLink = '/messaging/channels/1?message=6';
    final MessagingTarget? target = MessagingDeepLinks.fromRaw(deepLink);
    expect(target, isNotNull);
    expect(target!.channelId, 1);

    final GoRouter router = GoRouter(
      initialLocation: target.location,
      routes: messagingRoutes(),
    );

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          messagingRepositoryProvider.overrideWithValue(_StubRepo()),
          messageCacheProvider.overrideWithValue(InMemoryMessageCache()),
          currentUserIdProvider.overrideWithValue(5),
          reduceMotionProvider.overrideWithValue(true),
        ],
        child: MaterialApp.router(
          theme: buildCasaTheme(CasaThemeMode.dark),
          routerConfig: router,
        ),
      ),
    );
    await settle(tester);

    // The router landed on the chat screen for channel 1: its header shows the
    // channel name.
    expect(find.text('General'), findsWidgets);

    // Unmount so the ChatController's 8s poll timer is cancelled before teardown.
    await tester.pumpWidget(const SizedBox());
    await tester.pump();
  });
}
