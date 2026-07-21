// Messaging DI. The repository rides the F1 ApiClient; the offline cache is a
// Hive-backed store (overridable in tests). A small helper resolves the current
// user id so the cache is user-scoped and optimistic bubbles are authored.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../auth/auth_state.dart';
import '../../../core/config/providers.dart';
import '../data/message_cache.dart';
import '../data/messaging_repository.dart';
import '../models/message.dart';

/// The M14 wire surface.
final messagingRepositoryProvider = Provider<MessagingRepository>(
  (Ref ref) => MessagingRepository(ref.watch(apiClientProvider)),
);

/// The read-only offline message cache. Overridden with an in-memory cache in
/// tests; the app uses the Hive-backed store.
final messageCacheProvider = Provider<MessageCache>((Ref ref) => HiveMessageCache());

/// The signed-in user's id (0 when unknown), used to scope the cache.
final currentUserIdProvider = Provider<int>(
  (Ref ref) => ref.watch(authControllerProvider.select((AuthState s) => s.user?.id ?? 0)),
);

/// The signed-in user as a message author (for optimistic bubbles).
final currentSenderProvider = Provider<MessageSender>((Ref ref) {
  final AuthState auth = ref.watch(authControllerProvider);
  return MessageSender(
    userId: auth.user?.id ?? 0,
    name: auth.user?.name ?? 'You',
  );
});
