// Push rail providers. The default [pushProviderProvider] is the inactive fake:
// the correct dev behavior with no Firebase config (quiet degradation). Tests and
// the eventual FcmPushProvider override it. main.dart / bootstrap may override it
// with a real provider once firebase_messaging lands (docs/DEPS.md).
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'fake_push_provider.dart';
import 'push_controller.dart';
import 'push_provider.dart';
import 'push_router.dart';

/// The delivery seam. Overridden with FcmPushProvider when config lands.
final pushProviderProvider = Provider<PushProvider>((Ref ref) => FakePushProvider.inactive());

/// Maps push payloads onto go_router (deep links, membership re-check, foreground
/// suppression).
final pushRouterProvider = Provider<PushRouter>((Ref ref) => PushRouter(ref));

/// The push orchestration controller (init, token lifecycle, pre-permission).
final pushControllerProvider =
    NotifierProvider<PushController, PushState>(PushController.new);
