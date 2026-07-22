// F5 DoD: PushRouter. Deep-link taps resolve through the shared registry table to
// the correct go_router destination, honor the payload estate_id context switch,
// never leak a link to a non-member estate, and suppress a foreground message for
// the screen already open into a silent list update.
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

import 'push_test_kit.dart';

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

/// A stub router with the same paths the resolver targets but trivial screens, so
/// navigation never builds a heavy feature screen (or hits the network).
GoRouter buildStubRouter() {
  Widget page(String label) => Scaffold(body: Center(child: Text(label)));
  return GoRouter(
    initialLocation: '/home',
    routes: <RouteBase>[
      GoRoute(path: '/home', builder: (_, _) => page('home')),
      GoRoute(path: '/pay', builder: (_, _) => page('pay')),
      GoRoute(path: '/badge', builder: (_, _) => page('badge')),
      GoRoute(path: '/more', builder: (_, _) => page('more')),
      GoRoute(path: '/notifications', builder: (_, _) => page('notifications')),
      GoRoute(path: '/concierge', builder: (_, _) => page('concierge')),
      GoRoute(path: '/stay/:id', builder: (_, GoRouterState s) => page('stay ${s.pathParameters['id']}')),
      GoRoute(path: '/messaging', builder: (_, _) => page('messaging')),
      GoRoute(
        path: '/messaging/channels/:id',
        builder: (_, GoRouterState s) => page('channel ${s.pathParameters['id']}'),
      ),
    ],
  );
}

ProviderContainer buildRouterContainer(FakePushProvider push, FakeAuthController Function() authFactory) {
  return ProviderContainer(
    overrides: <dynamic>[
      pushProviderProvider.overrideWithValue(push),
      authControllerProvider.overrideWith(authFactory),
      routerProvider.overrideWith((Ref ref) => buildStubRouter()),
      notificationsRepositoryProvider.overrideWithValue(_FakeNotifRepo()),
    ].cast(),
  );
}

/// Mounts the stub router so go() runs the full parser/delegate pipeline.
Future<void> mountRouter(WidgetTester tester, ProviderContainer container) async {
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
}

String currentPath(ProviderContainer container) =>
    container.read(routerProvider).routerDelegate.currentConfiguration.uri.path;

PushMessage msg(Map<String, String> data) => PushMessage(data: data);

void main() {
  testWidgets('a community.channel tap routes to the exact chat screen',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'community.channel',
          'id': '5',
          'message': '99',
          'estate_id': '3',
          'category': 'community',
        }));
    await tester.pumpAndSettle();

    expect(currentPath(container), '/messaging/channels/5');
  });

  testWidgets('honors the payload estate_id context switch when the estate differs',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    final FakeAuthController auth =
        container.read(authControllerProvider.notifier) as FakeAuthController;
    auth.authenticatedWith(active: 3, estateIds: <int>[3, 7]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'community.channel',
          'id': '5',
          'estate_id': '7',
          'category': 'community',
        }));
    await tester.pumpAndSettle();

    expect(container.read(authControllerProvider).estateId, 7, reason: 'context switched');
    expect(currentPath(container), '/messaging/channels/5');
  });

  testWidgets('a link to a non-member estate does not leak (routes to notifications)',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    final FakeAuthController auth =
        container.read(authControllerProvider.notifier) as FakeAuthController;
    auth.authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'community.channel',
          'id': '5',
          'estate_id': '9',
          'category': 'community',
        }));
    await tester.pumpAndSettle();

    expect(currentPath(container), '/notifications');
    expect(container.read(authControllerProvider).estateId, 3, reason: 'no context switch to a non-member estate');
  });

  testWidgets('an unknown route key falls back to the notification center',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'totally.unknown',
          'estate_id': '3',
        }));
    await tester.pumpAndSettle();

    expect(currentPath(container), '/notifications');
  });

  testWidgets('money.checkout routes to the Pay tab', (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'money.checkout',
          'invoice_id': '12',
          'estate_id': '3',
          'category': 'money',
        }));
    await tester.pumpAndSettle();

    expect(currentPath(container), '/pay');
  });

  testWidgets('stay.welcome routes to the booking welcome pack (personal, no estate gate)',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    await container.read(pushRouterProvider).handleTap(msg(<String, String>{
          'route': 'stay.welcome',
          'booking_id': '55',
          'category': 'stay',
        }));
    await tester.pumpAndSettle();

    expect(currentPath(container), '/stay/55');
  });

  testWidgets('foreground message for the open screen becomes a silent list update',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);

    // Already reading channel 5.
    container.read(routerProvider).go('/messaging/channels/5');
    await tester.pumpAndSettle();

    final ForegroundDecision decision = await container.read(pushRouterProvider).handleForeground(
          msg(<String, String>{
            'route': 'community.channel',
            'id': '5',
            'estate_id': '3',
            'category': 'community',
          }),
        );

    expect(decision, ForegroundDecision.silent);
    expect(push.shownNotifications, isEmpty, reason: 'nothing shown on the lock screen');
  });

  testWidgets('foreground message for another screen shows a local notification',
      (WidgetTester tester) async {
    final FakePushProvider push = FakePushProvider.active();
    final ProviderContainer container = buildRouterContainer(push, FakeAuthController.new);
    addTearDown(container.dispose);
    (container.read(authControllerProvider.notifier) as FakeAuthController)
        .authenticatedWith(active: 3, estateIds: <int>[3]);
    await mountRouter(tester, container);
    // Currently on /home.

    final ForegroundDecision decision = await container.read(pushRouterProvider).handleForeground(
          msg(<String, String>{
            'route': 'community.channel',
            'id': '5',
            'estate_id': '3',
            'category': 'community',
          }),
        );

    expect(decision, ForegroundDecision.notified);
    expect(push.shownNotifications, hasLength(1));
  });
}
