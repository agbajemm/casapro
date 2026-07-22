// The go_router configuration (F1 shell). A resident tab scaffold via
// StatefulShellRoute.indexedStack, the auth routes, the notification center, and
// a redirect driven by auth phase. F5 extends this table for deep links.
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../auth/auth_state.dart';
import '../../auth/ui/login_screen.dart';
import '../../auth/ui/otp_screen.dart';
import '../../auth/ui/step_up_screen.dart';
import '../../features/concierge/ui/concierge_screen.dart';
import '../../features/messaging/messaging_routes.dart';
import '../../features/resident/deliveries/deliveries_routes.dart';
import '../../features/stayer/ui/stayer_welcome_screen.dart';
import '../config/providers.dart';
import '../notifications/notifications_screen.dart';
import '../push/pre_permission_card.dart';
import 'app_shell.dart';
import 'routes.dart';
import 'splash_screen.dart';
import 'tab_frames.dart';

final _rootKey = GlobalKey<NavigatorState>(debugLabel: 'root');
final _homeKey = GlobalKey<NavigatorState>(debugLabel: 'home');
final _payKey = GlobalKey<NavigatorState>(debugLabel: 'pay');
final _badgeKey = GlobalKey<NavigatorState>(debugLabel: 'badge');
final _moreKey = GlobalKey<NavigatorState>(debugLabel: 'more');

/// Bridges auth phase changes into a Listenable so go_router re-evaluates its
/// redirect without rebuilding the whole router.
class _AuthRefresh extends ChangeNotifier {
  _AuthRefresh(this._ref) {
    _sub = _ref.listen<AuthPhase>(
      authControllerProvider.select((AuthState s) => s.phase),
      (_, _) => notifyListeners(),
    );
  }

  final Ref _ref;
  late final ProviderSubscription<AuthPhase> _sub;

  @override
  void dispose() {
    _sub.close();
    super.dispose();
  }
}

final routerProvider = Provider<GoRouter>((Ref ref) {
  final _AuthRefresh refresh = _AuthRefresh(ref);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    navigatorKey: _rootKey,
    initialLocation: AppRoutes.splash,
    refreshListenable: refresh,
    redirect: (BuildContext context, GoRouterState state) {
      final AuthPhase phase = ref.read(authControllerProvider).phase;
      final String loc = state.matchedLocation;
      final bool onAuthRoute =
          loc == AppRoutes.login || loc == AppRoutes.otp || loc == AppRoutes.stepUp;
      final bool onSplash = loc == AppRoutes.splash;

      switch (phase) {
        case AuthPhase.unknown:
          return onSplash ? null : AppRoutes.splash;
        case AuthPhase.totpRequired:
          return loc == AppRoutes.stepUp ? null : AppRoutes.stepUp;
        case AuthPhase.unauthenticated:
          return onAuthRoute ? null : AppRoutes.login;
        case AuthPhase.authenticated:
          if (onSplash || onAuthRoute) return AppRoutes.home;
          return null;
      }
    },
    routes: <RouteBase>[
      GoRoute(path: AppRoutes.splash, builder: (_, _) => const SplashScreen()),
      GoRoute(path: AppRoutes.login, builder: (_, _) => const LoginScreen()),
      GoRoute(path: AppRoutes.otp, builder: (_, _) => const OtpScreen()),
      GoRoute(path: AppRoutes.stepUp, builder: (_, _) => const StepUpScreen()),
      GoRoute(
        path: AppRoutes.notifications,
        parentNavigatorKey: _rootKey,
        builder: (_, _) => const NotificationsScreen(),
      ),
      GoRoute(
        path: AppRoutes.concierge,
        parentNavigatorKey: _rootKey,
        builder: (_, _) => const ConciergeScreen(),
      ),
      GoRoute(
        path: '${AppRoutes.stayBase}/:bookingId',
        parentNavigatorKey: _rootKey,
        builder: (BuildContext context, GoRouterState state) {
          final int bookingId = int.tryParse(state.pathParameters['bookingId'] ?? '') ?? 0;
          return StayerWelcomeScreen(bookingId: bookingId);
        },
      ),
      // F4 messaging route table, merged by F5 (docs/qa/REQUESTS.md F4 entry).
      ...messagingRoutes(),
      // F6 resident deliveries: list + detail (access.delivery deep-link target).
      ...deliveriesRoutes(),
      StatefulShellRoute.indexedStack(
        // PushScope initializes the push rail and hosts the pre-permission card
        // over the resident surface (F5).
        builder: (BuildContext context, GoRouterState state, StatefulNavigationShell shell) =>
            PushScope(child: ResidentShell(navigationShell: shell)),
        branches: <StatefulShellBranch>[
          StatefulShellBranch(
            navigatorKey: _homeKey,
            routes: <RouteBase>[GoRoute(path: AppRoutes.home, builder: (_, _) => const HomeFrame())],
          ),
          StatefulShellBranch(
            navigatorKey: _payKey,
            routes: <RouteBase>[GoRoute(path: AppRoutes.pay, builder: (_, _) => const PayFrame())],
          ),
          StatefulShellBranch(
            navigatorKey: _badgeKey,
            routes: <RouteBase>[GoRoute(path: AppRoutes.badge, builder: (_, _) => const BadgeFrame())],
          ),
          StatefulShellBranch(
            navigatorKey: _moreKey,
            routes: <RouteBase>[GoRoute(path: AppRoutes.more, builder: (_, _) => const MoreFrame())],
          ),
        ],
      ),
    ],
  );
});
