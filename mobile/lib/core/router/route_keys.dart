// Deep-link route registry (docs/api/routes-registry.md). One table for email,
// push (Addendum B `route`) and AI SSE `done.deep_link`, so web and Flutter
// route identically. F5 extends this with the concrete destinations; F1 lays the
// key set and the resolver contract, and every key falls back to the
// notification center when unmapped (registry rule).
library;

/// Canonical deep-link keys, dot-namespaced by the Addendum B category map.
enum RouteKey {
  accessCode('access.code'),
  accessGateArrival('access.gate_arrival'),
  accessDelivery('access.delivery'),
  moneyInvoice('money.invoice'),
  moneyReceipt('money.receipt'),
  moneyCheckout('money.checkout'),
  communityChannel('community.channel'),
  communityAnnouncement('community.announcement'),
  communityPoll('community.poll'),
  operationsTicket('operations.ticket'),
  amenityReservation('amenity.reservation'),
  stayWelcome('stay.welcome'),
  stayDeposit('stay.deposit'),
  badgeMine('badge.mine'),
  wifiCard('wifi.card'),
  ownerReport('owner.report'),
  sosAlert('sos.alert');

  const RouteKey(this.wire);

  /// The dotted wire form used in payloads.
  final String wire;

  static RouteKey? fromWire(String? wire) {
    for (final RouteKey k in RouteKey.values) {
      if (k.wire == wire) return k;
    }
    return null;
  }
}

/// A parsed deep link: a known key plus its id params (ids only, never PII).
class DeepLink {
  const DeepLink({required this.key, this.params = const <String, String>{}});

  final RouteKey key;
  final Map<String, String> params;
}
