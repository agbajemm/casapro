// AccessController: the resident's access codes list plus minting. The latest
// codes cache offline in secure storage with a staleness stamp (F1 OfflineCache
// access-code slot; SECURITY.md F-mobile 11/12: credentials, user-scoped, wiped
// on logout). Offline reads are honestly stamped, never a silent stale read.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../../../core/offline/offline_cache.dart';
import 'access_models.dart';
import 'access_repository.dart';

final accessRepositoryProvider = Provider<AccessRepository>(
  (Ref ref) => AccessRepository(ref.watch(apiClientProvider)),
);

class AccessState {
  const AccessState({
    this.codes = const <AccessCode>[],
    this.loading = false,
    this.error,
    this.fromCache = false,
    this.cachedAt,
  });

  final List<AccessCode> codes;
  final bool loading;
  final ApiErrorCode? error;
  final bool fromCache;
  final DateTime? cachedAt;

  bool get isEmpty => codes.isEmpty && !loading && error == null;

  AccessState copyWith({
    List<AccessCode>? codes,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    bool? fromCache,
    DateTime? cachedAt,
  }) {
    return AccessState(
      codes: codes ?? this.codes,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      fromCache: fromCache ?? this.fromCache,
      cachedAt: cachedAt ?? this.cachedAt,
    );
  }
}

class AccessController extends Notifier<AccessState> {
  AccessRepository get _repo => ref.read(accessRepositoryProvider);
  OfflineCache get _cache => ref.read(offlineCacheProvider);
  int? get _userId => ref.read(authControllerProvider).user?.id;

  @override
  AccessState build() => const AccessState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    final int? userId = _userId;
    try {
      final List<AccessCode> codes = await _repo.list();
      if (userId != null) {
        await _cache.putAccessCodes(
          userId,
          <Map<String, dynamic>>[for (final AccessCode c in codes.take(20)) c.toJson()],
        );
      }
      state = state.copyWith(codes: codes, loading: false, fromCache: false, clearError: true);
    } on ApiException catch (e) {
      if (userId != null) {
        final Stamped<List<Map<String, dynamic>>>? cached = await _cache.readAccessCodes(userId);
        if (cached != null && cached.value.isNotEmpty) {
          state = state.copyWith(
            codes: <AccessCode>[for (final Map<String, dynamic> m in cached.value) AccessCode.fromJson(m)],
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

  /// Mints a code and prepends it to the list (throws [ApiException] to the
  /// caller so the mint screen can surface validation / offline).
  Future<AccessCode> mint({
    required AccessCodeType type,
    required String purpose,
    String? visitorName,
    String? visitorPhone,
    DateTime? startsAt,
    DateTime? endsAt,
    int? maxUses,
    Map<String, dynamic>? schedule,
  }) async {
    final AccessCode code = await _repo.mint(
      type: type,
      purpose: purpose,
      visitorName: visitorName,
      visitorPhone: visitorPhone,
      startsAt: startsAt,
      endsAt: endsAt,
      maxUses: maxUses,
      schedule: schedule,
    );
    state = state.copyWith(codes: <AccessCode>[code, ...state.codes], fromCache: false);
    final int? userId = _userId;
    if (userId != null) {
      await _cache.putAccessCodes(
        userId,
        <Map<String, dynamic>>[for (final AccessCode c in state.codes.take(20)) c.toJson()],
      );
    }
    return code;
  }

  Future<void> revoke(int id) async {
    await _repo.revoke(id);
    state = state.copyWith(
      codes: <AccessCode>[
        for (final AccessCode c in state.codes)
          if (c.id == id)
            AccessCode.fromJson(<String, dynamic>{...c.toJson(), 'status': 'revoked'})
          else
            c,
      ],
    );
  }
}

final accessControllerProvider =
    NotifierProvider<AccessController, AccessState>(AccessController.new);
