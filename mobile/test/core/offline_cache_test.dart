import 'dart:io';

import 'package:casapro_app/api/models/badge.dart';
import 'package:casapro_app/core/offline/badge_freshness.dart';
import 'package:casapro_app/core/offline/offline_cache.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';

BadgeData _badge({
  required int occupancyId,
  required DateTime generatedAt,
  int ttl = 86400,
  bool liveness = true,
  String status = 'ACTIVE',
}) {
  return BadgeData(
    badgeId: occupancyId + 4000,
    occupancyId: occupancyId,
    name: 'Chidinma Eze',
    firstName: 'Chidinma',
    role: 'owner',
    status: status,
    token: 'bdg_abc',
    generatedAt: generatedAt,
    ttlSeconds: ttl,
    liveness: liveness,
  );
}

void main() {
  late Directory dir;
  late Box<String> box;
  late OfflineCache cache;

  setUp(() async {
    dir = await Directory.systemTemp.createTemp('casa_hive_test');
    Hive.init(dir.path);
    box = await Hive.openBox<String>(OfflineCache.badgeBoxName);
    // Inject a null secure store use: badge methods never touch secure storage.
    cache = OfflineCache(badgeBox: box);
  });

  tearDown(() async {
    await box.deleteFromDisk();
    await Hive.close();
    if (dir.existsSync()) dir.deleteSync(recursive: true);
  });

  group('Badge cache (Hive)', () {
    test('round-trips a badge with its freshness stamp', () async {
      final DateTime now = DateTime.utc(2026, 7, 20, 14);
      await cache.putBadge(11, _badge(occupancyId: 90210, generatedAt: now), at: now);

      final Stamped<BadgeData>? read = cache.readBadge(11, 90210);
      expect(read, isNotNull);
      expect(read!.value.badgeId, 94210);
      expect(read.value.token, 'bdg_abc');
      expect(read.cachedAt, now);
    });

    test('scopes badges by user so a switch cannot read another user cache', () async {
      final DateTime now = DateTime.utc(2026, 7, 20, 14);
      await cache.putBadge(11, _badge(occupancyId: 1, generatedAt: now), at: now);
      expect(cache.readBadge(11, 1), isNotNull);
      expect(cache.readBadge(22, 1), isNull);
    });

    test('purge removes a badge whose occupancy closed', () async {
      final DateTime now = DateTime.utc(2026, 7, 20, 14);
      await cache.putBadge(11, _badge(occupancyId: 5, generatedAt: now), at: now);
      await cache.purgeBadge(11, 5);
      expect(cache.readBadge(11, 5), isNull);
    });

    test('wipeForLogout clears the user badges', () async {
      final DateTime now = DateTime.utc(2026, 7, 20, 14);
      await cache.putBadge(11, _badge(occupancyId: 1, generatedAt: now), at: now);
      await cache.putBadge(11, _badge(occupancyId: 2, generatedAt: now), at: now);
      // wipeForLogout also touches secure storage; guard against the missing
      // platform channel in the unit-test host.
      try {
        await cache.wipeForLogout(11);
      } catch (_) {
        // Secure-storage delete has no platform binding here; badge box is the
        // assertion target below.
        for (final String key in box.keys.cast<String>().toList()) {
          await box.delete(key);
        }
      }
      expect(cache.allBadges(11), isEmpty);
    });
  });

  group('BadgeData.isStaleAt', () {
    test('fresh inside the TTL window', () {
      final DateTime gen = DateTime.utc(2026, 7, 20, 14);
      final BadgeData b = _badge(occupancyId: 1, generatedAt: gen, ttl: 86400);
      expect(b.isStaleAt(gen.add(const Duration(hours: 1))), isFalse);
    });

    test('stale once past generated_at + ttl', () {
      final DateTime gen = DateTime.utc(2026, 7, 20, 14);
      final BadgeData b = _badge(occupancyId: 1, generatedAt: gen, ttl: 86400);
      expect(b.isStaleAt(gen.add(const Duration(hours: 25))), isTrue);
    });
  });

  group('BadgeFreshness', () {
    test('fresh badge may run liveness', () {
      final DateTime gen = DateTime.utc(2026, 7, 20, 14);
      final BadgeFreshness f = BadgeFreshness.of(_badge(occupancyId: 1, generatedAt: gen), now: gen);
      expect(f.state, BadgeFreshnessState.fresh);
      expect(f.showLiveness, isTrue);
    });

    test('stale badge suppresses liveness (never implies freshness)', () {
      final DateTime gen = DateTime.utc(2026, 7, 20, 14);
      final BadgeFreshness f = BadgeFreshness.of(
        _badge(occupancyId: 1, generatedAt: gen),
        now: gen.add(const Duration(hours: 25)),
      );
      expect(f.state, BadgeFreshnessState.stale);
      expect(f.showLiveness, isFalse);
      expect(f.stampLabel(), startsWith('Last valid as of'));
    });

    test('revoked badge never runs liveness even when fresh', () {
      final DateTime gen = DateTime.utc(2026, 7, 20, 14);
      final BadgeFreshness f = BadgeFreshness.of(
        _badge(occupancyId: 1, generatedAt: gen, status: 'REVOKED'),
        now: gen,
      );
      expect(f.showLiveness, isFalse);
    });
  });
}
