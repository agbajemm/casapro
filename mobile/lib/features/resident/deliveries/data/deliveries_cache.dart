// Offline delivery cache (F6 DoD, SYNTHESIS 2.4, SECURITY.md F-mobile 11): the
// resident's last known delivery STATES, cached read-only and clearly
// timestamped ("last known as of ..."). Never a silent stale read.
//
// A delivery's status/vendor/timeline is not a credential, so it lives in a Hive
// box, not secure storage. The access-code plaintext and courier phone (PII) are
// stripped before write (Delivery.toCacheJson), so no secret or PII touches the
// plain box. The box is opened lazily so this feature does not touch the
// F1-owned bootstrap; it is user-scoped and wiped on logout. Mirrors the F4
// message-cache pattern exactly.
import 'dart:convert';

import 'package:hive_ce/hive.dart';

import '../../../../core/offline/offline_cache.dart' show Stamped;
import '../delivery_models.dart';

/// The read-only offline delivery cache surface. Two implementations: a Hive box
/// (app) and an in-memory map (tests, and a graceful fallback when Hive is
/// unavailable).
abstract interface class DeliveriesCache {
  /// Reads the cached delivery list for a user, or null when nothing is cached.
  Future<Stamped<List<Delivery>>?> read(int userId);

  /// Caches the delivery list (state only, credential fields stripped).
  Future<void> write(int userId, List<Delivery> deliveries, {DateTime? at});

  /// Clears the cached deliveries for a user (logout / user switch).
  Future<void> wipeForUser(int userId);
}

/// The list cap. The offline set is deliberately small and state-only.
const int kMaxCachedDeliveries = 30;

String _key(int userId) => 'u$userId';

List<Delivery> _cap(List<Delivery> deliveries) {
  if (deliveries.length <= kMaxCachedDeliveries) return deliveries;
  return deliveries.sublist(0, kMaxCachedDeliveries);
}

/// Hive-backed cache. Opens its own box lazily (Hive is already initialized by
/// the F1 bootstrap in the running app).
class HiveDeliveriesCache implements DeliveriesCache {
  HiveDeliveriesCache();

  static const String boxName = 'casa_deliveries_cache';

  Box<String>? _box;

  Future<Box<String>?> _open() async {
    if (_box != null && _box!.isOpen) return _box;
    try {
      _box = Hive.isBoxOpen(boxName) ? Hive.box<String>(boxName) : await Hive.openBox<String>(boxName);
      return _box;
    } catch (_) {
      // Hive not initialized (e.g. a pure unit test): degrade to no cache rather
      // than crash. Offline honesty is preserved (no stale silent read).
      return null;
    }
  }

  @override
  Future<Stamped<List<Delivery>>?> read(int userId) async {
    final Box<String>? box = await _open();
    if (box == null) return null;
    final String? raw = box.get(_key(userId));
    if (raw == null) return null;
    final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
    final DateTime cachedAt = DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
        DateTime.fromMillisecondsSinceEpoch(0, isUtc: true);
    final List<dynamic> items = map['deliveries'] as List<dynamic>? ?? const <dynamic>[];
    return Stamped<List<Delivery>>(
      value: <Delivery>[
        for (final dynamic d in items) Delivery.fromJson((d as Map).cast<String, dynamic>()),
      ],
      cachedAt: cachedAt,
    );
  }

  @override
  Future<void> write(int userId, List<Delivery> deliveries, {DateTime? at}) async {
    final Box<String>? box = await _open();
    if (box == null) return;
    final DateTime stamp = (at ?? DateTime.now()).toUtc();
    await box.put(
      _key(userId),
      jsonEncode(<String, dynamic>{
        'cached_at': stamp.toIso8601String(),
        'deliveries': <Map<String, dynamic>>[for (final Delivery d in _cap(deliveries)) d.toCacheJson()],
      }),
    );
  }

  @override
  Future<void> wipeForUser(int userId) async {
    final Box<String>? box = await _open();
    if (box == null) return;
    await box.delete(_key(userId));
  }
}

/// In-memory cache for tests and the Hive-unavailable fallback.
class InMemoryDeliveriesCache implements DeliveriesCache {
  final Map<int, Stamped<List<Delivery>>> _store = <int, Stamped<List<Delivery>>>{};

  @override
  Future<Stamped<List<Delivery>>?> read(int userId) async => _store[userId];

  @override
  Future<void> write(int userId, List<Delivery> deliveries, {DateTime? at}) async {
    // Round-trip through the cache JSON so tests exercise the credential strip.
    _store[userId] = Stamped<List<Delivery>>(
      value: <Delivery>[
        for (final Delivery d in _cap(deliveries)) Delivery.fromJson(d.toCacheJson()),
      ],
      cachedAt: (at ?? DateTime.now()).toUtc(),
    );
  }

  @override
  Future<void> wipeForUser(int userId) async {
    _store.remove(userId);
  }
}
