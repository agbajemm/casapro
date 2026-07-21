// Resolves a concierge `done.deep_link` to a go_router location through the F1
// router table (DeepLinkResolver / RouteKey), so a money-moving intent routes to
// the payment screen and is never executed in chat (ai.md, PLAYBOOK 7 feature 1).
//
// The wire may be a dotted route key (`money.invoice`) or a path
// (`/billing/invoices/8841/pay`). Dotted keys resolve through the registry; a
// path is passed through as-is for F5's concrete destinations. Anything else
// returns null and the UI shows no action.
import '../../../core/router/deep_link_resolver.dart';
import '../../../core/router/route_keys.dart';

/// Maps a concierge deep link to a router location, or null when unroutable.
String? conciergeDeepLinkLocation(String? deepLink) {
  if (deepLink == null || deepLink.isEmpty) return null;
  const DeepLinkResolver resolver = DeepLinkResolver();

  final DeepLink? viaKey = resolver.fromPushRoute(deepLink, const <String, String>{});
  if (viaKey != null) return resolver.toLocation(viaKey);

  // Path form (F5 wires the concrete screen); pass through when it looks like a
  // route path, never a raw scheme or external URL.
  if (deepLink.startsWith('/')) return deepLink;
  return null;
}

/// A friendly label for the deep-link action chip, derived from the key/path.
String conciergeDeepLinkLabel(String? deepLink) {
  final RouteKey? key = RouteKey.fromWire(deepLink);
  if (key != null) {
    switch (key) {
      case RouteKey.moneyInvoice:
      case RouteKey.moneyCheckout:
        return 'Go to payment';
      case RouteKey.moneyReceipt:
        return 'View receipt';
      case RouteKey.accessCode:
        return 'View access code';
      case RouteKey.amenityReservation:
        return 'View reservation';
      case RouteKey.operationsTicket:
        return 'View request';
      default:
        return 'Open';
    }
  }
  if (deepLink != null && (deepLink.contains('/pay') || deepLink.contains('invoice'))) {
    return 'Go to payment';
  }
  return 'Open';
}
