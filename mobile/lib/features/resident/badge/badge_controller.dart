// BadgeController: loads the resident's badges (one per active occupancy),
// caches them offline (Hive, via F1 OfflineCache), and honestly presents the
// last valid cached badge when offline (badge.md 5, SECURITY.md F-mobile 8/9).
//
// Rules honoured here:
//   - cache at most the last valid badge per active occupancy;
//   - on a successful list, purge any cached occupancy no longer active
//     (the server is the revocation authority);
//   - offline: render the last cached badge, stamped, liveness suppressed once
//     stale (BadgeFreshness does the verdict);
//   - the public verify response is never cached (this controller never touches
//     /v/{token}).
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../api/models/badge.dart';
import '../../../auth/auth_state.dart';
import '../../../core/config/providers.dart';
import '../../../core/offline/offline_cache.dart';
import 'badge_repository.dart';

final badgeRepositoryProvider = Provider<BadgeRepository>(
  (Ref ref) => BadgeRepository(ref.watch(apiClientProvider)),
);

class BadgeState {
  const BadgeState({
    this.badges = const <BadgeData>[],
    this.loading = false,
    this.error,
    this.fromCache = false,
    this.cachedAt,
  });

  final List<BadgeData> badges;
  final bool loading;
  final ApiErrorCode? error;

  /// True when [badges] were read from the offline cache, not the network.
  final bool fromCache;

  /// When the offline cache was captured (for the honest stamp).
  final DateTime? cachedAt;

  bool get isEmpty => badges.isEmpty && !loading && error == null;

  BadgeState copyWith({
    List<BadgeData>? badges,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    bool? fromCache,
    DateTime? cachedAt,
  }) {
    return BadgeState(
      badges: badges ?? this.badges,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      fromCache: fromCache ?? this.fromCache,
      cachedAt: cachedAt ?? this.cachedAt,
    );
  }
}

class BadgeController extends Notifier<BadgeState> {
  BadgeRepository get _repo => ref.read(badgeRepositoryProvider);
  OfflineCache get _cache => ref.read(offlineCacheProvider);
  int? get _userId => ref.read(authControllerProvider).user?.id;

  @override
  BadgeState build() => const BadgeState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    final int? userId = _userId;
    try {
      final List<BadgeData> badges = await _repo.myBadges();
      if (userId != null) {
        // Refresh the cache and purge any occupancy no longer active.
        final Set<int> active = <int>{for (final BadgeData b in badges) b.occupancyId};
        for (final Stamped<BadgeData> cached in _cache.allBadges(userId)) {
          if (!active.contains(cached.value.occupancyId)) {
            await _cache.purgeBadge(userId, cached.value.occupancyId);
          }
        }
        for (final BadgeData b in badges) {
          await _cache.putBadge(userId, b);
        }
      }
      state = state.copyWith(
        badges: badges,
        loading: false,
        fromCache: false,
        clearError: true,
      );
    } on ApiException catch (e) {
      // Offline (or other read failure): fall back to the honest cached badge.
      if (userId != null) {
        final List<Stamped<BadgeData>> cached = _cache.allBadges(userId);
        if (cached.isNotEmpty) {
          state = state.copyWith(
            badges: <BadgeData>[for (final Stamped<BadgeData> s in cached) s.value],
            loading: false,
            fromCache: true,
            cachedAt: cached.first.cachedAt,
            error: e.isOffline ? null : e.code,
          );
          return;
        }
      }
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  /// Forces a token rotation and refreshes (badge.md 3.4). Best-effort.
  Future<void> rotate() async {
    try {
      await _repo.rotate();
    } on ApiException {
      // Rotation is optional; a failure just leaves the current token in place.
    }
    await load();
  }
}

final badgeControllerProvider =
    NotifierProvider<BadgeController, BadgeState>(BadgeController.new);

/// A stayer carries a booking-scoped token that still includes `me:badge`.
bool isStayerSession(AuthState s) => s.isStayer;
