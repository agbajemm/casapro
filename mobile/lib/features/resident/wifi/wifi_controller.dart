// WifiController: the resident's Connectivity Cards. Cards cache offline
// (metadata only, never a plaintext password: SECURITY.md F-mobile 10/11) with a
// staleness stamp. Reveal is NOT handled here: it lives ephemerally in the card
// widget's own state so a revealed password never survives the display session.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../api/models/wifi_card.dart';
import '../../../core/config/providers.dart';
import '../../../core/offline/offline_cache.dart';
import 'wifi_repository.dart';

final wifiRepositoryProvider = Provider<WifiRepository>(
  (Ref ref) => WifiRepository(ref.watch(apiClientProvider)),
);

class WifiState {
  const WifiState({
    this.cards = const <WifiCard>[],
    this.loading = false,
    this.error,
    this.fromCache = false,
    this.cachedAt,
  });

  final List<WifiCard> cards;
  final bool loading;
  final ApiErrorCode? error;
  final bool fromCache;
  final DateTime? cachedAt;

  bool get isEmpty => cards.isEmpty && !loading && error == null;

  WifiState copyWith({
    List<WifiCard>? cards,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    bool? fromCache,
    DateTime? cachedAt,
  }) {
    return WifiState(
      cards: cards ?? this.cards,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      fromCache: fromCache ?? this.fromCache,
      cachedAt: cachedAt ?? this.cachedAt,
    );
  }
}

class WifiController extends Notifier<WifiState> {
  WifiRepository get _repo => ref.read(wifiRepositoryProvider);
  OfflineCache get _cache => ref.read(offlineCacheProvider);
  int? get _userId => ref.read(authControllerProvider).user?.id;

  @override
  WifiState build() => const WifiState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    final int? userId = _userId;
    try {
      final List<WifiCard> cards = await _repo.cards();
      if (userId != null) await _cache.putWifiCards(userId, cards);
      state = state.copyWith(cards: cards, loading: false, fromCache: false, clearError: true);
    } on ApiException catch (e) {
      if (userId != null) {
        final Stamped<List<WifiCard>>? cached = await _cache.readWifiCards(userId);
        if (cached != null && cached.value.isNotEmpty) {
          state = state.copyWith(
            cards: cached.value,
            loading: false,
            fromCache: true,
            cachedAt: cached.cachedAt,
            error: e.isOffline ? null : e.code,
          );
          return;
        }
      }
      state = state.copyWith(loading: false, error: e.code);
    }
  }
}

final wifiControllerProvider = NotifierProvider<WifiController, WifiState>(WifiController.new);
