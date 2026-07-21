// DeepLinkResolver: parses a `casapro://` URI or a push `route` key into a
// [DeepLink], and maps a resolved key to a go_router location. F5 fills in the
// concrete per-key destinations and the membership re-check (SECURITY.md
// F-mobile 13); F1 provides the parse + the safe fallback so an unknown or
// out-of-scope key lands on the notification center, never leaking data.
import 'route_keys.dart';
import 'routes.dart';

class DeepLinkResolver {
  const DeepLinkResolver();

  /// Parses a push payload `route` key plus params.
  DeepLink? fromPushRoute(String? routeKey, Map<String, String> params) {
    final RouteKey? key = RouteKey.fromWire(routeKey);
    if (key == null) return null;
    return DeepLink(key: key, params: params);
  }

  /// Parses a `casapro://{namespace}/{...}` URI. Returns null when the scheme or
  /// key is unknown (caller falls back to the notification center).
  DeepLink? fromUri(Uri uri) {
    if (uri.scheme != 'casapro') return null;
    // casapro://access/logs/55021 -> namespace "access"; the registry key set
    // is authoritative, so match on the leading dotted key where possible.
    final List<String> segments = <String>[uri.host, ...uri.pathSegments]
        .where((String s) => s.isNotEmpty)
        .toList();
    if (segments.isEmpty) return null;
    // Try the two-segment dotted form first (e.g. "money" + "invoice").
    if (segments.length >= 2) {
      final RouteKey? twoPart = RouteKey.fromWire('${segments[0]}.${segments[1]}');
      if (twoPart != null) {
        return DeepLink(key: twoPart, params: _tailParams(segments.skip(2).toList()));
      }
    }
    return null;
  }

  /// Maps a resolved deep link to a location. F1 routes the keys it owns
  /// (badge, wifi, notifications); everything else defers to the notification
  /// center until F5 wires the destination.
  String toLocation(DeepLink link) {
    switch (link.key) {
      case RouteKey.badgeMine:
        return AppRoutes.badge;
      case RouteKey.wifiCard:
        // WiFi lives under the More frame in the F1 shell scaffold.
        return AppRoutes.more;
      default:
        // Unknown-to-F1 destinations fall back to the notification center
        // (registry rule; F5 replaces these with real screens).
        return AppRoutes.notifications;
    }
  }

  Map<String, String> _tailParams(List<String> tail) {
    if (tail.isEmpty) return const <String, String>{};
    return <String, String>{'id': tail.last};
  }
}
