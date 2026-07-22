// Delivery deep-link resolution (F6 push tie-in; routes-registry.md
// access.delivery). A push payload with the access.delivery route key and a
// delivery_id resolves to the delivery detail location, so a tapped delivery
// notification lands on the live status screen (SECURITY.md F-mobile 13).
import 'package:casapro_app/core/router/deep_link_resolver.dart';
import 'package:casapro_app/core/router/route_keys.dart';
import 'package:casapro_app/features/resident/deliveries/deliveries_routes.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  const DeepLinkResolver resolver = DeepLinkResolver();

  test('access.delivery + delivery_id resolves to the detail location', () {
    final DeepLink? link =
        resolver.fromPushRoute('access.delivery', <String, String>{'delivery_id': '90551'});
    expect(link, isNotNull);
    expect(link!.key, RouteKey.accessDelivery);
    expect(resolver.toLocation(link), '/deliveries/90551');
  });

  test('access.delivery tolerates the generic id param', () {
    final DeepLink link =
        DeepLink(key: RouteKey.accessDelivery, params: const <String, String>{'id': '42'});
    expect(resolver.toLocation(link), '/deliveries/42');
  });

  test('access.delivery with no id falls back to the notification center (no misroute)', () {
    final DeepLink link =
        DeepLink(key: RouteKey.accessDelivery, params: const <String, String>{});
    expect(resolver.toLocation(link), '/notifications');
  });

  test('the feature location helper matches the resolver', () {
    expect(deliveryDeepLinkLocation(<String, String>{'delivery_id': '90551'}), '/deliveries/90551');
    expect(deliveryDeepLinkLocation(<String, String>{}), isNull);
    expect(DeliveriesRoutes.detail(90551), '/deliveries/90551');
  });
}
