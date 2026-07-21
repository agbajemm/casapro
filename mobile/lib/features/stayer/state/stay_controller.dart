// StayController: loads and holds the stayer session for one booking, with an
// honest, timestamped view (SYNTHESIS 2.5: offline is a designed state, never a
// silent stale read). It exposes loading / data / error / offline and a
// "last synced" stamp the welcome pack renders.
//
// The stay session is NOT written to disk: it carries the plaintext gate code
// and WiFi reveal is in-memory only (SECURITY.md F-mobile 10/11). Offline is
// therefore a retry state, not a stale cache read.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../data/stay_repository.dart';
import '../models/stay_models.dart';

/// Where the load is in its lifecycle.
enum StayPhase { idle, loading, ready, offline, error }

class StayViewState {
  const StayViewState({
    this.phase = StayPhase.idle,
    this.bookingId,
    this.session,
    this.lastSyncedAt,
    this.errorCode,
    this.errorMessage,
    this.houseRulesBusy = false,
  });

  final StayPhase phase;
  final int? bookingId;
  final StaySession? session;
  final DateTime? lastSyncedAt;
  final ApiErrorCode? errorCode;
  final String? errorMessage;

  /// True while an accept-house-rules round trip is in flight.
  final bool houseRulesBusy;

  bool get isLoading => phase == StayPhase.loading && session == null;
  bool get isOffline => phase == StayPhase.offline;

  StayViewState copyWith({
    StayPhase? phase,
    int? bookingId,
    StaySession? session,
    DateTime? lastSyncedAt,
    ApiErrorCode? errorCode,
    String? errorMessage,
    bool? houseRulesBusy,
    bool clearError = false,
  }) {
    return StayViewState(
      phase: phase ?? this.phase,
      bookingId: bookingId ?? this.bookingId,
      session: session ?? this.session,
      lastSyncedAt: lastSyncedAt ?? this.lastSyncedAt,
      errorCode: clearError ? null : (errorCode ?? this.errorCode),
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
      houseRulesBusy: houseRulesBusy ?? this.houseRulesBusy,
    );
  }
}

class StayController extends Notifier<StayViewState> {
  StayRepository get _repo => ref.read(stayRepositoryProvider);

  @override
  StayViewState build() => const StayViewState();

  /// Loads the booking. Call once with the booking id from the direct link /
  /// deep link. Re-entrant: a pull-to-refresh keeps the current session visible
  /// while it revalidates.
  Future<void> load(int bookingId, {bool refresh = false}) async {
    final bool keepVisible = refresh && state.session != null;
    state = state.copyWith(
      phase: keepVisible ? state.phase : StayPhase.loading,
      bookingId: bookingId,
      clearError: true,
    );
    try {
      final StaySession session = await _repo.session(bookingId);
      state = state.copyWith(
        phase: StayPhase.ready,
        session: session,
        lastSyncedAt: DateTime.now().toUtc(),
        clearError: true,
      );
    } on ApiException catch (e) {
      if (e.isOffline) {
        // Keep any already-loaded session on screen with its stamp; otherwise a
        // designed offline state (never a dead-end spinner).
        state = state.copyWith(phase: StayPhase.offline, errorCode: e.code, errorMessage: e.message);
      } else {
        state = state.copyWith(phase: StayPhase.error, errorCode: e.code, errorMessage: e.message);
      }
    }
  }

  /// Accepts the house rules with the typed signature, then reloads so the
  /// welcome pack reflects the recorded acceptance.
  Future<HouseRulesAcceptance?> acceptHouseRules({required String signatureName}) async {
    final int? bookingId = state.bookingId;
    if (bookingId == null || state.houseRulesBusy) return null;
    state = state.copyWith(houseRulesBusy: true, clearError: true);
    try {
      final HouseRulesAcceptance receipt =
          await _repo.acceptHouseRules(bookingId, signatureName: signatureName);
      state = state.copyWith(houseRulesBusy: false);
      await load(bookingId, refresh: true);
      return receipt;
    } on ApiException catch (e) {
      state = state.copyWith(houseRulesBusy: false, errorCode: e.code, errorMessage: e.message);
      return null;
    }
  }
}

/// The `/stay/*` repository, over the shared authenticated client.
final stayRepositoryProvider = Provider<StayRepository>(
  (Ref ref) => StayRepository(ref.watch(apiClientProvider)),
);

/// The stayer session controller (one active booking at a time).
final stayControllerProvider =
    NotifierProvider<StayController, StayViewState>(StayController.new);
