// DeliveriesController tests (F6): expect prepends the minted delivery; a load
// failure falls back to the last known cached states, honestly stamped
// (fromCache) and never a silent stale read; hold/release upsert in place.
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/features/resident/deliveries/data/deliveries_cache.dart';
import 'package:casapro_app/features/resident/deliveries/deliveries_controller.dart';
import 'package:casapro_app/features/resident/deliveries/deliveries_repository.dart';
import 'package:casapro_app/features/resident/deliveries/delivery_models.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// A fake repository: every network method is overridden. The [ApiClient] handed
/// to super is never exercised.
class _FakeRepo extends DeliveriesRepository {
  _FakeRepo()
      : super(ApiClient(config: ApiConfig.fromEnvironment(), session: () => const AnonymousSession()));

  List<Delivery> listResult = <Delivery>[];
  ApiException? listError;
  Delivery? expectResult;
  Delivery? holdResult;
  Delivery? releaseResult;
  ApiException? releaseError;

  int? lastNamedOccupancyId;
  ReleaseResolution? lastResolution;

  @override
  Future<List<Delivery>> list({String? status, String? kind}) async {
    if (listError != null) throw listError!;
    return listResult;
  }

  @override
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
    return expectResult!;
  }

  @override
  Future<Delivery> hold(int id) async => holdResult!;

  @override
  Future<Delivery> release(int id, ReleaseResolution resolution, {int? namedOccupancyId}) async {
    lastResolution = resolution;
    lastNamedOccupancyId = namedOccupancyId;
    if (releaseError != null) throw releaseError!;
    return releaseResult!;
  }
}

Delivery _delivery(int id, String status, {String vendor = 'Chowdeck', String? code}) =>
    Delivery.fromJson(<String, dynamic>{
      'id': id,
      'status': status,
      'vendor': vendor,
      'unit': <String, dynamic>{'id': 5031, 'label': 'B-1204'},
      if (code != null) 'access_code': <String, dynamic>{'id': 1, 'code': code},
    });

ProviderContainer _container(_FakeRepo repo, DeliveriesCache cache) {
  final ProviderContainer container = ProviderContainer(
    overrides: [
      deliveriesRepositoryProvider.overrideWithValue(repo),
      deliveriesCacheProvider.overrideWithValue(cache),
      deliveriesUserIdProvider.overrideWithValue(42),
    ],
  );
  addTearDown(container.dispose);
  return container;
}

void main() {
  test('load warms the cache and marks fromCache false', () async {
    final _FakeRepo repo = _FakeRepo()..listResult = <Delivery>[_delivery(1, 'arrived')];
    final InMemoryDeliveriesCache cache = InMemoryDeliveriesCache();
    final ProviderContainer c = _container(repo, cache);

    await c.read(deliveriesControllerProvider.notifier).load();
    final DeliveriesState state = c.read(deliveriesControllerProvider);
    expect(state.deliveries.length, 1);
    expect(state.fromCache, isFalse);
    expect(state.error, isNull);
    // The cache was warmed for user 42.
    expect((await cache.read(42))!.value.single.id, 1);
  });

  test('offline load falls back to the cached states, honestly stamped', () async {
    final InMemoryDeliveriesCache cache = InMemoryDeliveriesCache();
    final DateTime cachedAt = DateTime.utc(2026, 7, 21, 12);
    await cache.write(42, <Delivery>[_delivery(9, 'in_custody', code: '704518')], at: cachedAt);

    final _FakeRepo repo = _FakeRepo()
      ..listError = const ApiException(code: ApiErrorCode.offline, message: 'offline');
    final ProviderContainer c = _container(repo, cache);

    await c.read(deliveriesControllerProvider.notifier).load();
    final DeliveriesState state = c.read(deliveriesControllerProvider);
    expect(state.deliveries.length, 1);
    expect(state.fromCache, isTrue);
    expect(state.cachedAt, cachedAt);
    // Offline is not surfaced as an error when a cache read succeeds.
    expect(state.error, isNull);
    // The credential never survived to disk.
    expect(state.deliveries.single.code, isNull);
  });

  test('a non-offline failure with no cache surfaces the error', () async {
    final _FakeRepo repo = _FakeRepo()
      ..listError = const ApiException(code: ApiErrorCode.serverError, message: 'boom');
    final ProviderContainer c = _container(repo, InMemoryDeliveriesCache());

    await c.read(deliveriesControllerProvider.notifier).load();
    expect(c.read(deliveriesControllerProvider).error, ApiErrorCode.serverError);
  });

  test('expect prepends the minted delivery', () async {
    final _FakeRepo repo = _FakeRepo()
      ..listResult = <Delivery>[_delivery(1, 'collected')]
      ..expectResult = _delivery(2, 'expected', code: '704518');
    final ProviderContainer c = _container(repo, InMemoryDeliveriesCache());

    await c.read(deliveriesControllerProvider.notifier).load();
    final Delivery minted = await c.read(deliveriesControllerProvider.notifier).expect(
          unitId: 5031,
          vendor: 'Chowdeck',
          preference: DropPreference.callMe,
        );
    expect(minted.code?.code, '704518');
    expect(c.read(deliveriesControllerProvider).deliveries.first.id, 2);
  });

  test('release forwards the resolution and named occupant, then upserts', () async {
    final _FakeRepo repo = _FakeRepo()
      ..listResult = <Delivery>[_delivery(3, 'arrived')]
      ..releaseResult = _delivery(3, 'in_custody');
    final ProviderContainer c = _container(repo, InMemoryDeliveriesCache());

    await c.read(deliveriesControllerProvider.notifier).load();
    await c.read(deliveriesControllerProvider.notifier).release(
          3,
          ReleaseResolution.handToStaff,
          namedOccupancyId: 90877,
        );
    expect(repo.lastResolution, ReleaseResolution.handToStaff);
    expect(repo.lastNamedOccupancyId, 90877);
    expect(c.read(deliveriesControllerProvider).deliveries.single.status, DeliveryStatus.inCustody);
  });

  test('a release denial (422 not-a-registered-occupant) throws to the caller', () async {
    final _FakeRepo repo = _FakeRepo()
      ..listResult = <Delivery>[_delivery(3, 'arrived')]
      ..releaseError = const ApiException(
        code: ApiErrorCode.validationFailed,
        message: 'validation failed',
        fields: <String, String>{'named_occupancy_id': 'not_a_registered_occupant'},
      );
    final ProviderContainer c = _container(repo, InMemoryDeliveriesCache());
    await c.read(deliveriesControllerProvider.notifier).load();

    await expectLater(
      c.read(deliveriesControllerProvider.notifier).release(3, ReleaseResolution.handToStaff, namedOccupancyId: 5),
      throwsA(isA<ApiException>().having((ApiException e) => e.fields['named_occupancy_id'], 'field', 'not_a_registered_occupant')),
    );
  });
}
