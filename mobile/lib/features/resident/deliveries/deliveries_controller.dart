// DeliveriesController: the resident's delivery list plus expect/hold/release.
// The last known states cache read-only in a Hive box with a staleness stamp
// (F6 DoD; SECURITY.md F-mobile 11: state only, no credential or PII on disk).
// Offline reads are honestly stamped, never a silent stale read.
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../auth/auth_state.dart';
import '../../../core/config/providers.dart';
import '../../../core/offline/offline_cache.dart';
import 'data/deliveries_cache.dart';
import 'deliveries_repository.dart';
import 'delivery_models.dart';
import 'vendor_models.dart';

final deliveriesRepositoryProvider = Provider<DeliveriesRepository>(
  (Ref ref) => DeliveriesRepository(ref.watch(apiClientProvider)),
);

/// The read-only offline delivery cache. Hive-backed in the app; a test overrides
/// this with an in-memory implementation.
final deliveriesCacheProvider = Provider<DeliveriesCache>((Ref ref) => HiveDeliveriesCache());

/// The signed-in user id, used to scope the offline cache. Reads auth state in
/// the app; a test overrides it with a fixed id (mirrors messaging's
/// currentUserIdProvider).
final deliveriesUserIdProvider =
    Provider<int?>((Ref ref) => ref.watch(authControllerProvider.select((AuthState s) => s.user?.id)));

class DeliveriesState {
  const DeliveriesState({
    this.deliveries = const <Delivery>[],
    this.loading = false,
    this.error,
    this.fromCache = false,
    this.cachedAt,
  });

  final List<Delivery> deliveries;
  final bool loading;
  final ApiErrorCode? error;

  /// True when [deliveries] came from the offline cache (render the stamp).
  final bool fromCache;
  final DateTime? cachedAt;

  bool get isEmpty => deliveries.isEmpty && !loading && error == null;

  DeliveriesState copyWith({
    List<Delivery>? deliveries,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    bool? fromCache,
    DateTime? cachedAt,
  }) {
    return DeliveriesState(
      deliveries: deliveries ?? this.deliveries,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      fromCache: fromCache ?? this.fromCache,
      cachedAt: cachedAt ?? this.cachedAt,
    );
  }
}

class DeliveriesController extends Notifier<DeliveriesState> {
  DeliveriesRepository get _repo => ref.read(deliveriesRepositoryProvider);
  DeliveriesCache get _cache => ref.read(deliveriesCacheProvider);
  int? get _userId => ref.read(deliveriesUserIdProvider);

  Timer? _poll;

  @override
  DeliveriesState build() {
    ref.onDispose(() => _poll?.cancel());
    return const DeliveriesState();
  }

  /// Loads the list from the API, warming the offline cache. On failure it falls
  /// back to the last known cached states, honestly stamped.
  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    final int? userId = _userId;
    try {
      final List<Delivery> deliveries = await _repo.list();
      if (userId != null) await _cache.write(userId, deliveries);
      state = state.copyWith(
        deliveries: deliveries,
        loading: false,
        fromCache: false,
        cachedAt: DateTime.now().toUtc(),
        clearError: true,
      );
      _startPoll();
    } on ApiException catch (e) {
      if (userId != null) {
        final Stamped<List<Delivery>>? cached = await _cache.read(userId);
        if (cached != null && cached.value.isNotEmpty) {
          state = state.copyWith(
            deliveries: cached.value,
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

  /// A quiet background refresh (30s poll and the foreground-suppressed push
  /// update): re-fetch without flipping the loading skeleton.
  Future<void> refresh() async {
    final int? userId = _userId;
    try {
      final List<Delivery> deliveries = await _repo.list();
      if (userId != null) await _cache.write(userId, deliveries);
      state = state.copyWith(
        deliveries: deliveries,
        fromCache: false,
        cachedAt: DateTime.now().toUtc(),
        clearError: true,
      );
    } on ApiException {
      // Keep the last good state on a transient poll failure.
    }
  }

  void _startPoll() {
    _poll?.cancel();
    // 30s resident poll when realtime is off (deliveries.md Section 5).
    _poll = Timer.periodic(const Duration(seconds: 30), (_) => refresh());
  }

  /// Expects a delivery and prepends it (throws [ApiException] to the caller so
  /// the expect screen can surface validation / offline).
  Future<Delivery> expect({
    required int unitId,
    required String vendor,
    required DropPreference preference,
    String? description,
    String? courierPhone,
    DeliveryWindow? window,
    bool perishable = false,
    int? savedVendorId,
    int? namedOccupancyId,
  }) async {
    final Delivery delivery = await _repo.expect(
      unitId: unitId,
      vendor: vendor,
      preference: preference,
      description: description,
      courierPhone: courierPhone,
      window: window,
      perishable: perishable,
      savedVendorId: savedVendorId,
      namedOccupancyId: namedOccupancyId,
    );
    state = state.copyWith(
      deliveries: <Delivery>[delivery, ...state.deliveries],
      fromCache: false,
    );
    final int? userId = _userId;
    if (userId != null) await _cache.write(userId, state.deliveries);
    return delivery;
  }

  /// Replaces a delivery in the list after an in-place action (hold/release/detail
  /// refresh), keeping the list and the offline cache in sync.
  void upsert(Delivery delivery) {
    final bool exists = state.deliveries.any((Delivery d) => d.id == delivery.id);
    final List<Delivery> next = exists
        ? <Delivery>[for (final Delivery d in state.deliveries) if (d.id == delivery.id) delivery else d]
        : <Delivery>[delivery, ...state.deliveries];
    state = state.copyWith(deliveries: next, fromCache: false);
    final int? userId = _userId;
    if (userId != null) unawaited(_cache.write(userId, next));
  }

  Future<void> hold(int id) async => upsert(await _repo.hold(id));

  Future<void> release(int id, ReleaseResolution resolution, {int? namedOccupancyId}) async =>
      upsert(await _repo.release(id, resolution, namedOccupancyId: namedOccupancyId));
}

final deliveriesControllerProvider =
    NotifierProvider<DeliveriesController, DeliveriesState>(DeliveriesController.new);

// ---- Saved vendors ---------------------------------------------------------

class SavedVendorsState {
  const SavedVendorsState({this.vendors = const <SavedVendor>[], this.loading = false, this.error});

  final List<SavedVendor> vendors;
  final bool loading;
  final ApiErrorCode? error;

  bool get isEmpty => vendors.isEmpty && !loading && error == null;

  SavedVendorsState copyWith({
    List<SavedVendor>? vendors,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
  }) {
    return SavedVendorsState(
      vendors: vendors ?? this.vendors,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class SavedVendorsController extends Notifier<SavedVendorsState> {
  DeliveriesRepository get _repo => ref.read(deliveriesRepositoryProvider);

  @override
  SavedVendorsState build() => const SavedVendorsState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final List<SavedVendor> vendors = await _repo.savedVendors();
      state = state.copyWith(vendors: vendors, loading: false, clearError: true);
    } on ApiException catch (e) {
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  Future<void> create(String label, DropPreference preference) async {
    final SavedVendor vendor = await _repo.createSavedVendor(label, preference);
    state = state.copyWith(vendors: <SavedVendor>[vendor, ...state.vendors], clearError: true);
  }

  Future<void> update(int id, {String? label, DropPreference? preference}) async {
    final SavedVendor updated = await _repo.updateSavedVendor(id, label: label, preference: preference);
    state = state.copyWith(
      vendors: <SavedVendor>[for (final SavedVendor v in state.vendors) if (v.id == id) updated else v],
    );
  }

  Future<void> remove(int id) async {
    await _repo.deleteSavedVendor(id);
    state = state.copyWith(vendors: <SavedVendor>[for (final SavedVendor v in state.vendors) if (v.id != id) v]);
  }
}

final savedVendorsControllerProvider =
    NotifierProvider<SavedVendorsController, SavedVendorsState>(SavedVendorsController.new);

// ---- Occupancy (unit + household members) ----------------------------------

/// The resident's active occupancies, used to resolve the unit a delivery is
/// expected on. Cached for the session via a FutureProvider.
final residentOccupanciesProvider = FutureProvider<List<ResidentOccupancy>>((Ref ref) async {
  final List<ResidentOccupancy> occ = await ref.watch(deliveriesRepositoryProvider).myOccupancies();
  return <ResidentOccupancy>[for (final ResidentOccupancy o in occ) if (o.isActive) o];
});

/// The active household members / staff under a primary occupancy: the candidates
/// for "hand to named household member".
final householdMembersProvider =
    FutureProvider.family<List<HouseholdMember>, int>((Ref ref, int occupancyId) async {
  final List<HouseholdMember> members =
      await ref.watch(deliveriesRepositoryProvider).householdMembers(occupancyId);
  return <HouseholdMember>[for (final HouseholdMember m in members) if (m.isActive) m];
});
