// Offline cache foundation (F1, SYNTHESIS 2.4, badge.md 5, SECURITY.md F-mobile
// 8/11/12). The allowed offline set only: badge, wifi cards, latest access
// codes, each stamped with a "last valid as of" timestamp. No invoices,
// statements or identity media ever touch disk.
//
// Storage split honours the security checklist:
//   - Badge: Hive box. A badge is a public-verify mechanic (screenshotting is
//     allowed by design), not a secret, so it lives in the fast local box with
//     its freshness stamp.
//   - WiFi cards and access codes: SECURE storage (SECURITY.md 12: cached
//     credentials in Keychain/Keystore, scoped to the user, wiped on logout).
// Every entry is scoped by user id so a user switch cannot read another user's
// cache; [wipeForLogout] clears both stores.
import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:hive_ce/hive.dart';

import '../../api/models/badge.dart';
import '../../api/models/wifi_card.dart';

/// A cached value plus the moment it was captured (its "last valid as of").
class Stamped<T> {
  const Stamped({required this.value, required this.cachedAt});

  final T value;
  final DateTime cachedAt;
}

class OfflineCache {
  OfflineCache({required this.badgeBox, FlutterSecureStorage? secure})
      : _secure = secure ??
            const FlutterSecureStorage(
              iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
            );

  /// The Hive box name for badges.
  static const String badgeBoxName = 'casa_badge_cache';

  /// The Hive box backing the badge cache (Keystore/Keychain-backed credentials
  /// live in [_secure]; the badge is a public-verify mechanic, not a secret).
  final Box<String> badgeBox;
  final FlutterSecureStorage _secure;

  // ---- Badge (Hive) -------------------------------------------------------

  String _badgeKey(int userId, int occupancyId) => 'u$userId:occ$occupancyId';

  /// Persists at most the last valid badge per active occupancy (badge.md 5).
  Future<void> putBadge(int userId, BadgeData badge, {DateTime? at}) async {
    final DateTime stamp = (at ?? DateTime.now()).toUtc();
    await badgeBox.put(
      _badgeKey(userId, badge.occupancyId),
      jsonEncode(<String, dynamic>{'cached_at': stamp.toIso8601String(), 'badge': badge.toJson()}),
    );
  }

  Stamped<BadgeData>? readBadge(int userId, int occupancyId) {
    final String? raw = badgeBox.get(_badgeKey(userId, occupancyId));
    if (raw == null) return null;
    final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
    final DateTime cachedAt = DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
        DateTime.fromMillisecondsSinceEpoch(0, isUtc: true);
    return Stamped<BadgeData>(
      value: BadgeData.fromJson(map['badge'] as Map<String, dynamic>),
      cachedAt: cachedAt,
    );
  }

  /// Purges a cached badge whose occupancy the client learns is closed
  /// (badge.md 5: the server is always the revocation authority).
  Future<void> purgeBadge(int userId, int occupancyId) async {
    await badgeBox.delete(_badgeKey(userId, occupancyId));
  }

  List<Stamped<BadgeData>> allBadges(int userId) {
    final List<Stamped<BadgeData>> out = <Stamped<BadgeData>>[];
    for (final String key in badgeBox.keys.cast<String>()) {
      if (!key.startsWith('u$userId:')) continue;
      final String? raw = badgeBox.get(key);
      if (raw == null) continue;
      final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
      out.add(Stamped<BadgeData>(
        value: BadgeData.fromJson(map['badge'] as Map<String, dynamic>),
        cachedAt: DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
            DateTime.fromMillisecondsSinceEpoch(0, isUtc: true),
      ));
    }
    return out;
  }

  // ---- WiFi cards (secure storage) ---------------------------------------

  String _wifiKey(int userId) => 'casa_wifi_cards_u$userId';

  /// Caches the connectivity cards (metadata only, never a plaintext password,
  /// SECURITY.md 10) with a freshness stamp.
  Future<void> putWifiCards(int userId, List<WifiCard> cards, {DateTime? at}) async {
    final DateTime stamp = (at ?? DateTime.now()).toUtc();
    await _secure.write(
      key: _wifiKey(userId),
      value: jsonEncode(<String, dynamic>{
        'cached_at': stamp.toIso8601String(),
        'cards': <Map<String, dynamic>>[for (final WifiCard c in cards) c.toJson()],
      }),
    );
  }

  Future<Stamped<List<WifiCard>>?> readWifiCards(int userId) async {
    final String? raw = await _secure.read(key: _wifiKey(userId));
    if (raw == null) return null;
    final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
    final List<dynamic> list = map['cards'] as List<dynamic>? ?? const <dynamic>[];
    return Stamped<List<WifiCard>>(
      value: <WifiCard>[for (final dynamic c in list) WifiCard.fromJson(c as Map<String, dynamic>)],
      cachedAt: DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
          DateTime.fromMillisecondsSinceEpoch(0, isUtc: true),
    );
  }

  // ---- Access codes (secure storage) -------------------------------------
  // B3 owns the access-code DTO; F1 provides the timestamped credential slot so
  // that surface has a cache to write into. Stored as opaque JSON maps.

  String _codesKey(int userId) => 'casa_access_codes_u$userId';

  Future<void> putAccessCodes(int userId, List<Map<String, dynamic>> codes, {DateTime? at}) async {
    final DateTime stamp = (at ?? DateTime.now()).toUtc();
    await _secure.write(
      key: _codesKey(userId),
      value: jsonEncode(<String, dynamic>{'cached_at': stamp.toIso8601String(), 'codes': codes}),
    );
  }

  Future<Stamped<List<Map<String, dynamic>>>?> readAccessCodes(int userId) async {
    final String? raw = await _secure.read(key: _codesKey(userId));
    if (raw == null) return null;
    final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
    final List<dynamic> list = map['codes'] as List<dynamic>? ?? const <dynamic>[];
    return Stamped<List<Map<String, dynamic>>>(
      value: <Map<String, dynamic>>[for (final dynamic c in list) (c as Map).cast<String, dynamic>()],
      cachedAt: DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
          DateTime.fromMillisecondsSinceEpoch(0, isUtc: true),
    );
  }

  // ---- Lifecycle ----------------------------------------------------------

  /// Clears everything for the given user (logout / user switch). Badges and all
  /// secure credential slots go with the session.
  Future<void> wipeForLogout(int userId) async {
    for (final String key in badgeBox.keys.cast<String>().toList()) {
      if (key.startsWith('u$userId:')) await badgeBox.delete(key);
    }
    await _secure.delete(key: _wifiKey(userId));
    await _secure.delete(key: _codesKey(userId));
  }

  /// Nuclear wipe of the badge box (used when the user id is unknown, e.g. a
  /// hard reset). Secure slots are per-user and cleared by [wipeForLogout].
  Future<void> clearAllBadges() async => badgeBox.clear();
}
