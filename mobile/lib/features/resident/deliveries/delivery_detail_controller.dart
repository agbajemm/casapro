// DeliveryDetailController: a single delivery's live status, custody trail and
// arrival actions (let up / hold / release to a named occupant). Polls every 30s
// when realtime is off (deliveries.md Section 5); a foreground push while this
// screen is open is suppressed to a silent refresh (the poll and refresh() pick
// up the new state). Actions surface [ApiException] to the caller so the release
// screen can render the 403 / 422 denial honestly.
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import 'deliveries_controller.dart';
import 'deliveries_repository.dart';
import 'delivery_models.dart';

class DeliveryDetailState {
  const DeliveryDetailState({this.delivery, this.loading = false, this.error});

  final Delivery? delivery;
  final bool loading;
  final ApiErrorCode? error;

  DeliveryDetailState copyWith({
    Delivery? delivery,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
  }) {
    return DeliveryDetailState(
      delivery: delivery ?? this.delivery,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class DeliveryDetailController extends Notifier<DeliveryDetailState> {
  DeliveryDetailController(this.deliveryId);

  /// The delivery this controller drives (the family argument, passed via the
  /// constructor per the Riverpod 3 family-notifier contract).
  final int deliveryId;

  DeliveriesRepository get _repo => ref.read(deliveriesRepositoryProvider);
  Timer? _poll;

  @override
  DeliveryDetailState build() {
    ref.onDispose(() => _poll?.cancel());
    return const DeliveryDetailState();
  }

  Future<void> load() async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final Delivery delivery = await _repo.get(deliveryId);
      state = state.copyWith(delivery: delivery, loading: false, clearError: true);
      _syncList(delivery);
      _startPoll();
    } on ApiException catch (e) {
      // On failure keep any state we already had (seeded from the list) so the
      // screen is not a dead end; otherwise surface the error.
      state = state.copyWith(loading: false, error: state.delivery == null ? e.code : null);
    }
  }

  /// Seeds the detail from a list row so the screen opens instantly, then loads
  /// the full record (with its events trail) in the background.
  void seed(Delivery delivery) {
    if (state.delivery == null) state = state.copyWith(delivery: delivery);
  }

  Future<void> refresh() async {
    try {
      final Delivery delivery = await _repo.get(deliveryId);
      state = state.copyWith(delivery: delivery, clearError: true);
      _syncList(delivery);
    } on ApiException {
      // Keep the last good state on a transient poll failure.
    }
  }

  Future<void> hold() async {
    final Delivery delivery = await _repo.hold(deliveryId);
    state = state.copyWith(delivery: delivery);
    _syncList(delivery);
  }

  /// Authorizes an arrival resolution. Throws [ApiException] (e.g. a 422 for a
  /// non-occupant named receiver) so the caller can render the denial.
  Future<void> release(ReleaseResolution resolution, {int? namedOccupancyId}) async {
    final Delivery delivery =
        await _repo.release(deliveryId, resolution, namedOccupancyId: namedOccupancyId);
    state = state.copyWith(delivery: delivery);
    _syncList(delivery);
  }

  void _syncList(Delivery delivery) {
    ref.read(deliveriesControllerProvider.notifier).upsert(delivery);
  }

  void _startPoll() {
    _poll?.cancel();
    final Delivery? d = state.delivery;
    if (d != null && d.isCollected) return; // a closed delivery does not advance
    _poll = Timer.periodic(const Duration(seconds: 30), (_) => refresh());
  }
}

final deliveryDetailControllerProvider =
    NotifierProvider.family<DeliveryDetailController, DeliveryDetailState, int>(
        DeliveryDetailController.new);
