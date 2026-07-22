// Delivery routing touchpoints (F6 defines these; wired into the F1/F5-owned
// router + DeepLinkResolver, see docs/qa/REQUESTS.md). Kept in the owned feature
// path so the shell composes them and the `access.delivery` deep link resolves
// identically to web.
//
// The registry key `access.delivery` (+ `delivery_id`) resolves to the delivery
// detail location; the resident reaches the list from the More hub.
import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';

import 'ui/deliveries_screen.dart';
import 'ui/delivery_detail_screen.dart';

/// Delivery-surface locations.
abstract final class DeliveriesRoutes {
  const DeliveriesRoutes._();

  static const String list = '/deliveries';

  static String detail(Object id) => '/deliveries/$id';
}

/// The GoRoutes the shell composes (merged into routerProvider's root routes).
List<RouteBase> deliveriesRoutes() => <RouteBase>[
      GoRoute(
        path: DeliveriesRoutes.list,
        builder: (BuildContext context, GoRouterState state) => const DeliveriesScreen(),
      ),
      GoRoute(
        path: '${DeliveriesRoutes.list}/:deliveryId',
        builder: (BuildContext context, GoRouterState state) {
          final int id = int.tryParse(state.pathParameters['deliveryId'] ?? '') ?? 0;
          return DeliveryDetailScreen(deliveryId: id);
        },
      ),
    ];

/// Resolves the push/registry `access.delivery` key to the detail location, or
/// null when the payload carries no delivery id (caller falls back to the
/// notification center). Params are ids only (registry rule).
String? deliveryDeepLinkLocation(Map<String, String> params) {
  final int? id = int.tryParse(params['delivery_id'] ?? params['id'] ?? '');
  if (id == null) return null;
  return DeliveriesRoutes.detail(id);
}
