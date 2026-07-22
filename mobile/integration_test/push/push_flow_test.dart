// F5 integration (device-runnable, server-free): drives the fully wired push
// rail through the PushController listeners, exactly as firebase_messaging would.
// Covers the terminated-state launch tap, a background tap with an estate_id
// context switch, and the foreground suppression rule. Deterministic on any
// device (it uses the FakePushProvider seam and a stub router), so it is green
// without an emulator or the live API; the live token round-trip is the separate
// token_registration_live_test.dart (Q3-deferred, needs the seeded server).
//
// Run: flutter test integration_test/push/push_flow_test.dart
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/envelope.dart';
import 'package:casapro_app/api/models/notification.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/core/config/providers.dart';
import 'package:casapro_app/core/notifications/notifications_controller.dart';
import 'package:casapro_app/core/notifications/notifications_repository.dart';
import 'package:casapro_app/core/push/push.dart';
import 'package:casapro_app/core/router/app_router.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:integration_test/integration_test.dart';

import '../../test/core/push/push_test_kit.dart';

class _FakeNotifRepo extends NotificationsRepository {
  _FakeNotifRepo()
      : super(ApiClient(
          config: ApiConfig.fromEnvironment(),
          session: () => const AnonymousSession(),
        ));

  @override
  Future<int> unreadCount() async => 0;

  @override
  Future<ApiListResponse<NotificationItem>> list({int? afterId}) async =>
      const ApiListResponse<NotificationItem>(data: <NotificationItem>[]);
}

GoRouter _stubRouter() {
  Widget page(String label) => Scaffold(body: Center(child: Text(label)));
  return GoRouter(
    initialLocation: '/home',
    routes: <RouteBase>[
      GoRoute(path: '/home', builder: (_, _) => page('home')),
      GoRoute(path: '/pay', builder: (_, _) => page('pay')),
      GoRoute(path: '/notifications', builder: (_, _) => page('notifications')),
      GoRoute(
        path: '/messaging/channels/:id',
        builder: (_, GoRouterState s) => page('channel ${s.pathParameters['id']}'),
      ),
    ],
  );
}

String _path(ProviderContainer c) =>
    c.read(routerProvider).routerDelegate.currentConfiguration.uri.path;

PushMessage _msg(Map<String, String> data) => PushMessage(data: data);

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  Future<ProviderContainer> mount(
    WidgetTester tester,
    FakePushProvider push, {
    required int active,
    required List<int> estateIds,
  }) async {
    final RecordingAuthRepository repo = RecordingAuthRepository();
    final ProviderContainer container = ProviderContainer(
      overrides: <dynamic>[
        pushProviderProvider.overrideWithValue(push),
        authRepositoryProvider.overrideWithValue(repo),
        authControllerProvider.overrideWith(FakeAuthController.new),
        routerProvider.overrideWith((Ref ref) => _stubRouter()),
        notificationsRepositoryProvider.overrideWithValue(_FakeNotifRepo()),
      ].cast(),
    );
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: active, estateIds: estateIds);
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: container,
        child: Consumer(
          builder: (BuildContext context, WidgetRef ref, _) =>
              MaterialApp.router(routerConfig: ref.watch(routerProvider)),
        ),
      ),
    );
    await tester.pumpAndSettle();
    return container;
  }

  testWidgets('a terminated-state launch tap routes to the target screen on init',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    push.setInitialMessage(_msg(<String, String>{
      'route': 'community.channel',
      'id': '5',
      'estate_id': '3',
      'category': 'community',
    }));
    final ProviderContainer container = await mount(tester, push, active: 3, estateIds: <int>[3]);
    addTearDown(container.dispose);

    await container.read(pushControllerProvider.notifier).initialize();
    await tester.pumpAndSettle();

    expect(_path(container), '/messaging/channels/5');
  });

  testWidgets('a background tap switches estate context then routes',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = await mount(tester, push, active: 3, estateIds: <int>[3, 7]);
    addTearDown(container.dispose);
    await container.read(pushControllerProvider.notifier).initialize();
    await tester.pumpAndSettle();

    push.emitTap(_msg(<String, String>{
      'route': 'community.channel',
      'id': '8',
      'estate_id': '7',
      'category': 'community',
    }));
    await tester.pumpAndSettle();

    expect(container.read(authControllerProvider).estateId, 7);
    expect(_path(container), '/messaging/channels/8');
  });

  testWidgets('a foreground message for the open screen is suppressed to a silent update',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = await mount(tester, push, active: 3, estateIds: <int>[3]);
    addTearDown(container.dispose);
    await container.read(pushControllerProvider.notifier).initialize();
    await tester.pumpAndSettle();

    container.read(routerProvider).go('/messaging/channels/5');
    await tester.pumpAndSettle();

    // Same channel: silent, nothing shown.
    push.emitForeground(_msg(<String, String>{
      'route': 'community.channel',
      'id': '5',
      'estate_id': '3',
      'category': 'community',
    }));
    await tester.pumpAndSettle();
    expect(push.shownNotifications, isEmpty);

    // A different channel while on 5: a local notification is shown.
    push.emitForeground(_msg(<String, String>{
      'route': 'community.channel',
      'id': '9',
      'estate_id': '3',
      'category': 'community',
    }));
    await tester.pumpAndSettle();
    expect(push.shownNotifications, hasLength(1));
  });
}
