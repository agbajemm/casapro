// App-wide dependency providers (Riverpod). This is the composition root every
// layer reads from: config, secure storage, offline cache, the API client, the
// session bridge, and the auth controller.
//
// Wiring note: [apiClientProvider] and [sessionSourceProvider] reference the
// auth controller lazily (ref.read at request time), so there is no build-time
// cycle even though the client authenticates from auth state.
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_ce/hive.dart';

import '../../api/api_client.dart';
import '../../api/api_config.dart';
import '../../api/session_source.dart';
import '../../auth/auth_controller.dart';
import '../../auth/auth_repository.dart';
import '../../auth/auth_state.dart';
import '../../auth/session_source_impl.dart';
import '../offline/offline_cache.dart';
import '../storage/secure_token_store.dart';

/// Build-time API base (dart-define CASA_API_BASE).
final apiConfigProvider = Provider<ApiConfig>((Ref ref) => ApiConfig.fromEnvironment());

/// Secure storage for tokens and cached credentials.
final secureTokenStoreProvider = Provider<SecureTokenStore>((Ref ref) => SecureTokenStore());

/// The opened Hive badge box. Overridden in bootstrap (main / integration test)
/// with the concrete box; unopened in unit tests that never touch the cache.
final badgeBoxProvider = Provider<Box<String>>((Ref ref) {
  throw UnimplementedError(
    'badgeBoxProvider must be overridden in bootstrap with an opened Hive box.',
  );
});

/// The offline cache facade (badge in Hive, credentials in secure storage).
final offlineCacheProvider = Provider<OfflineCache>(
  (Ref ref) => OfflineCache(badgeBox: ref.watch(badgeBoxProvider)),
);

/// The read-only session view the API client attaches to every request.
final sessionSourceProvider = Provider<SessionSource>((Ref ref) => RiverpodSessionSource(ref));

/// The dio-based API client.
final apiClientProvider = Provider<ApiClient>(
  (Ref ref) => ApiClient(
    config: ref.watch(apiConfigProvider),
    session: () => ref.read(sessionSourceProvider),
  ),
);

/// Auth + /me repository.
final authRepositoryProvider = Provider<AuthRepository>(
  (Ref ref) => AuthRepository(ref.watch(apiClientProvider)),
);

/// The app auth controller (bootstrap, login, OTP, estate switch, step-up,
/// logout). The router redirects on its phase.
final authControllerProvider =
    NotifierProvider<AuthController, AuthState>(AuthController.new);
