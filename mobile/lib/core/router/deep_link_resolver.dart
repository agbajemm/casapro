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

  /// Maps a resolved deep link to a go_router location (routes-registry.md).
  ///
  /// Keys with a dedicated screen resolve to it; keys whose resident detail
  /// screen is reached only via in-app navigation (not a go_router route) resolve
  /// to their nearest routed surface (the owning tab), and truly unrouted keys
  /// fall back to the notification center (the registry's unknown-key rule), so a
  /// deep link never dead-ends or leaks. See docs/qa/REQUESTS.md for the deferred
  /// per-entity resident routes (invoice / code / ticket detail).
  String toLocation(DeepLink link) {
    switch (link.key) {
      case RouteKey.badgeMine:
        return AppRoutes.badge;
      case RouteKey.wifiCard:
        // WiFi lives under the More frame in the F1 shell scaffold.
        return AppRoutes.more;
      case RouteKey.moneyInvoice:
      case RouteKey.moneyReceipt:
      case RouteKey.moneyCheckout:
        // The Pay tab is the resident billing surface (AI money intents land
        // here per the registry's money.checkout row).
        return AppRoutes.pay;
      case RouteKey.communityChannel:
        return _channelLocation(link.params);
      case RouteKey.stayWelcome:
      case RouteKey.stayDeposit:
        final String? bookingId = link.params['booking_id'] ??
            link.params['deposit_id'] ??
            link.params['id'];
        return bookingId == null ? AppRoutes.notifications : AppRoutes.stay(bookingId);
      case RouteKey.accessDelivery:
        // F6 delivery detail (`/deliveries/{id}`). Inlined to keep core decoupled
        // from the deliveries feature, mirroring the community.channel handling.
        final String? deliveryId = link.params['delivery_id'] ?? link.params['id'];
        return deliveryId == null ? AppRoutes.notifications : '/deliveries/$deliveryId';
      case RouteKey.accessCode:
      case RouteKey.accessGateArrival:
      case RouteKey.operationsTicket:
      case RouteKey.amenityReservation:
      case RouteKey.communityAnnouncement:
      case RouteKey.communityPoll:
      case RouteKey.ownerReport:
      case RouteKey.sosAlert:
        // Detail screen is Navigator-pushed, not a go_router route yet; land on
        // the notification center (registry fallback) rather than misroute.
        return AppRoutes.notifications;
    }
  }

  /// Builds the messaging channel location from the payload params. Mirrors
  /// MessagingRoutes.channel so web and Flutter resolve `community.channel`
  /// identically, without a core -> feature import.
  String _channelLocation(Map<String, String> params) {
    final String? channelId = params['id'] ?? params['channel_id'];
    if (channelId == null) return AppRoutes.notifications;
    final String? message = params['message'] ?? params['message_id'];
    final String base = '/messaging/channels/$channelId';
    return message == null ? base : '$base?message=$message';
  }

  Map<String, String> _tailParams(List<String> tail) {
    if (tail.isEmpty) return const <String, String>{};
    return <String, String>{'id': tail.last};
  }
}
