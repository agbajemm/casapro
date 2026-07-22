// PushRouter: the single place a push payload becomes a go_router destination
// (ADDENDUM_B B5, f-mobile checklist item 13 and 14). It uses the same
// DeepLinkResolver table as the email deep links and the concierge intents, so
// every rail routes identically.
//
// On tap (background or terminated) it re-checks estate membership and honors the
// payload `estate_id` context switch before navigating, so a link to an estate
// the user is not in never leaks. On a foreground message it decides between a
// local notification and a silent list update when the target screen is already
// open.
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../api/models/estate.dart';
import '../../auth/auth_state.dart';
import '../config/providers.dart';
import '../notifications/notifications_controller.dart';
import '../router/app_router.dart';
import '../router/deep_link_resolver.dart';
import '../router/route_keys.dart';
import '../router/routes.dart';
import 'push_message.dart';
import 'push_providers.dart';

/// What a foreground message resulted in.
enum ForegroundDecision {
  /// A local notification was shown (the user is not on the target screen).
  notified,

  /// Suppressed to a silent in-app list update (already on the target screen).
  silent,
}

/// Registry keys that are personal (non-tenant) and always allowed for the
/// signed-in user, so a membership check never wrongly blocks a badge or stay
/// link (which carry no estate the resident "belongs" to in the same sense).
const Set<RouteKey> _personalKeys = <RouteKey>{
  RouteKey.badgeMine,
  RouteKey.wifiCard,
  RouteKey.stayWelcome,
  RouteKey.stayDeposit,
};

class PushRouter {
  PushRouter(this._ref);

  final Ref _ref;

  static const DeepLinkResolver _resolver = DeepLinkResolver();

  /// Resolves a tapped notification and navigates. Falls back to the
  /// notification center on an unknown key or a non-member estate (no leak).
  Future<void> handleTap(PushMessage message) async {
    final DeepLink? link = _resolver.fromPushRoute(message.routeKey, message.params);
    if (link == null) {
      _go(AppRoutes.notifications);
      return;
    }
    final bool allowed = await _ensureEstateContext(link, message.estateId);
    if (!allowed) {
      _go(AppRoutes.notifications);
      return;
    }
    _go(_resolver.toLocation(link));
  }

  /// Decides how a foreground message surfaces. When the exact target screen is
  /// already open the push becomes a silent list update; otherwise it renders as
  /// a local notification with nothing beyond the template copy (B3 redaction).
  Future<ForegroundDecision> handleForeground(PushMessage message) async {
    final DeepLink? link = _resolver.fromPushRoute(message.routeKey, message.params);
    final String target = link == null ? AppRoutes.notifications : _resolver.toLocation(link);

    if (_isSameScreen(target)) {
      // Silent: refresh in-app data (the open chat channel already runs its own
      // poll; a general list refresh keeps the notification center honest) and
      // show nothing on the lock screen or in the tray.
      await _ref.read(notificationsControllerProvider.notifier).refresh();
      return ForegroundDecision.silent;
    }

    await _ref.read(pushProviderProvider).showLocalNotification(message);
    return ForegroundDecision.notified;
  }

  /// Confirms the target estate is one the user belongs to, switching the active
  /// estate when the payload names a different one. Returns false for a
  /// non-member (caller routes to the notification center).
  Future<bool> _ensureEstateContext(DeepLink link, String? estateIdRaw) async {
    if (_personalKeys.contains(link.key)) return true;
    if (estateIdRaw == null || estateIdRaw.isEmpty) return true;
    final int? estateId = int.tryParse(estateIdRaw);
    if (estateId == null) return true;

    final AuthState auth = _ref.read(authControllerProvider);
    final bool member = auth.estates.any((EstateMembership e) => e.estateId == estateId);
    if (!member) return false;

    if (auth.estateId != estateId) {
      await _ref.read(authControllerProvider.notifier).selectEstate(estateId);
    }
    return true;
  }

  bool _isSameScreen(String target) => _pathOf(_currentLocation()) == _pathOf(target);

  String _pathOf(String location) => Uri.parse(location).path;

  String _currentLocation() {
    final GoRouter router = _ref.read(routerProvider);
    return router.routerDelegate.currentConfiguration.uri.toString();
  }

  void _go(String location) => _ref.read(routerProvider).go(location);
}
