// Offline message cache (SYNTHESIS 2.4, SECURITY.md F-mobile 11): the last 50
// messages per channel, cached read-only and clearly timestamped ("last synced
// as of ..."). No send from the cache, no attachment media persisted to disk
// beyond the read-only text set. Every entry is scoped to the current user id
// and wiped on logout, mirroring the F1 OfflineCache contract.
//
// Message text is not a credential (unlike wifi/access codes), so it lives in a
// Hive box, not secure storage. The box is opened lazily so this feature does
// not need to touch the F1-owned bootstrap.
import 'dart:convert';

import 'package:hive_ce/hive.dart';

import '../../../core/offline/offline_cache.dart' show Stamped;
import '../models/message.dart';

/// The read-only offline message cache surface. Two implementations: a Hive
/// box (app) and an in-memory map (tests, and a graceful fallback when Hive is
/// unavailable).
abstract interface class MessageCache {
  /// Reads the cached page for a channel, or null when nothing is cached.
  Future<Stamped<List<Message>>?> read(int userId, int channelId);

  /// Caches the most recent messages for a channel (capped at [maxPerChannel]).
  Future<void> write(int userId, int channelId, List<Message> messages, {DateTime? at});

  /// Clears every cached channel for a user (logout / user switch).
  Future<void> wipeForUser(int userId);
}

/// The per-channel cap. The offline set is deliberately small and text-only.
const int kMaxCachedMessagesPerChannel = 50;

String _key(int userId, int channelId) => 'u$userId:c$channelId';

List<Message> _capTail(List<Message> messages) {
  // Keep ascending order and the newest [kMaxCachedMessagesPerChannel].
  final List<Message> sorted = <Message>[...messages]
    ..sort((Message a, Message b) => a.id.compareTo(b.id));
  if (sorted.length <= kMaxCachedMessagesPerChannel) return sorted;
  return sorted.sublist(sorted.length - kMaxCachedMessagesPerChannel);
}

/// Hive-backed cache. Opens its own box lazily (Hive is already initialized by
/// the F1 bootstrap in the running app).
class HiveMessageCache implements MessageCache {
  HiveMessageCache();

  static const String boxName = 'casa_messages_cache';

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
  Future<Stamped<List<Message>>?> read(int userId, int channelId) async {
    final Box<String>? box = await _open();
    if (box == null) return null;
    final String? raw = box.get(_key(userId, channelId));
    if (raw == null) return null;
    final Map<String, dynamic> map = jsonDecode(raw) as Map<String, dynamic>;
    final DateTime cachedAt = DateTime.tryParse(map['cached_at'] as String? ?? '')?.toUtc() ??
        DateTime.fromMillisecondsSinceEpoch(0, isUtc: true);
    final List<dynamic> items = map['messages'] as List<dynamic>? ?? const <dynamic>[];
    return Stamped<List<Message>>(
      value: <Message>[
        for (final dynamic m in items) Message.fromJson((m as Map).cast<String, dynamic>()),
      ],
      cachedAt: cachedAt,
    );
  }

  @override
  Future<void> write(int userId, int channelId, List<Message> messages, {DateTime? at}) async {
    final Box<String>? box = await _open();
    if (box == null) return;
    final List<Message> capped = _capTail(messages.where((Message m) => !m.isPending && !m.isFailed).toList());
    final DateTime stamp = (at ?? DateTime.now()).toUtc();
    await box.put(
      _key(userId, channelId),
      jsonEncode(<String, dynamic>{
        'cached_at': stamp.toIso8601String(),
        'messages': <Map<String, dynamic>>[for (final Message m in capped) m.toCacheJson()],
      }),
    );
  }

  @override
  Future<void> wipeForUser(int userId) async {
    final Box<String>? box = await _open();
    if (box == null) return;
    for (final String k in box.keys.cast<String>().toList()) {
      if (k.startsWith('u$userId:')) await box.delete(k);
    }
  }
}

/// In-memory cache for tests and Hive-unavailable fallback.
class InMemoryMessageCache implements MessageCache {
  final Map<String, Stamped<List<Message>>> _store = <String, Stamped<List<Message>>>{};

  @override
  Future<Stamped<List<Message>>?> read(int userId, int channelId) async =>
      _store[_key(userId, channelId)];

  @override
  Future<void> write(int userId, int channelId, List<Message> messages, {DateTime? at}) async {
    _store[_key(userId, channelId)] = Stamped<List<Message>>(
      value: _capTail(messages.where((Message m) => !m.isPending && !m.isFailed).toList()),
      cachedAt: (at ?? DateTime.now()).toUtc(),
    );
  }

  @override
  Future<void> wipeForUser(int userId) async {
    _store.removeWhere((String k, _) => k.startsWith('u$userId:'));
  }
}
