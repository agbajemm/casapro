// Messaging routing touchpoints (F4 defines these; F5 merges them into the
// F1-owned router + DeepLinkResolver, see docs/qa/REQUESTS.md). Kept in the
// owned feature path so the shell composes them and the deep-link forms resolve
// identically to web.
//
// Two deep-link forms are handled:
//   1. the push/registry route key `community.channel` (+ `id`, optional
//      `message`), per RouteKey.communityChannel;
//   2. the in-app notification `deep_link` the live API emits, which is a web
//      relative path `/messaging/channels/{id}?message={id}` (verified against
//      the seeded server). This bypasses the casapro:// scheme the F1 resolver
//      expects, so we parse it here.
import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';

import '../../core/router/route_keys.dart';
import 'ui/channel_list_screen.dart';
import 'ui/channel_prefs_screen.dart';
import 'ui/chat_screen.dart';

/// Message-surface locations. The chat path mirrors the server deep link exactly
/// so a notification `deep_link` needs no rewriting.
abstract final class MessagingRoutes {
  const MessagingRoutes._();

  static const String list = '/messaging';
  static const String channelBase = '/messaging/channels';

  static String channel(int id, {int? focusMessageId}) =>
      focusMessageId == null ? '$channelBase/$id' : '$channelBase/$id?message=$focusMessageId';
}

/// The GoRoutes the F1 shell composes (F5 wires these into routerProvider).
List<RouteBase> messagingRoutes() => <RouteBase>[
      GoRoute(
        path: MessagingRoutes.list,
        builder: (BuildContext context, GoRouterState state) => const ChannelListScreen(),
      ),
      GoRoute(
        path: '${MessagingRoutes.list}/preferences',
        builder: (BuildContext context, GoRouterState state) => const ChannelPrefsScreen(),
      ),
      GoRoute(
        path: '${MessagingRoutes.channelBase}/:channelId',
        builder: (BuildContext context, GoRouterState state) {
          final int channelId = int.tryParse(state.pathParameters['channelId'] ?? '') ?? 0;
          final int? focus = int.tryParse(state.uri.queryParameters['message'] ?? '');
          return ChatScreen(channelId: channelId, focusMessageId: focus);
        },
      ),
    ];

/// A resolved messaging destination: the channel and the optional focus message.
class MessagingTarget {
  const MessagingTarget({required this.channelId, this.focusMessageId});

  final int channelId;
  final int? focusMessageId;

  String get location => MessagingRoutes.channel(channelId, focusMessageId: focusMessageId);
}

/// Resolves the messaging deep-link forms to a target, or null when the input is
/// not a messaging link (caller falls back to the notification center).
abstract final class MessagingDeepLinks {
  const MessagingDeepLinks._();

  /// The registry route key this surface owns.
  static const RouteKey routeKey = RouteKey.communityChannel;

  /// Resolves the push/registry `community.channel` key plus its params.
  static MessagingTarget? fromRouteKey(RouteKey key, Map<String, String> params) {
    if (key != RouteKey.communityChannel) return null;
    final int? channelId = int.tryParse(params['id'] ?? params['channel_id'] ?? '');
    if (channelId == null) return null;
    return MessagingTarget(
      channelId: channelId,
      focusMessageId: int.tryParse(params['message'] ?? params['message_id'] ?? ''),
    );
  }

  /// Resolves the in-app notification `deep_link` string, either the web path
  /// `/messaging/channels/{id}?message={id}` or a `casapro://community/channel/{id}`
  /// URI form.
  static MessagingTarget? fromRaw(String? deepLink) {
    if (deepLink == null || deepLink.isEmpty) return null;
    final Uri? uri = Uri.tryParse(deepLink);
    if (uri == null) return null;

    // casapro://community/channel/{id}?message={id}
    if (uri.scheme == 'casapro') {
      final List<String> segs = <String>[uri.host, ...uri.pathSegments].where((String s) => s.isNotEmpty).toList();
      final int channelIdx = segs.indexOf('channel');
      if (channelIdx != -1 && channelIdx + 1 < segs.length) {
        final int? channelId = int.tryParse(segs[channelIdx + 1]);
        if (channelId != null) {
          return MessagingTarget(
            channelId: channelId,
            focusMessageId: int.tryParse(uri.queryParameters['message'] ?? ''),
          );
        }
      }
      return null;
    }

    // Web relative path: /messaging/channels/{id}?message={id}
    final List<String> segments = uri.pathSegments;
    final int idx = segments.indexOf('channels');
    if (idx != -1 && idx + 1 < segments.length) {
      final int? channelId = int.tryParse(segments[idx + 1]);
      if (channelId != null && (segments.contains('messaging') || segments.first == 'channels')) {
        return MessagingTarget(
          channelId: channelId,
          focusMessageId: int.tryParse(uri.queryParameters['message'] ?? ''),
        );
      }
    }
    return null;
  }
}
