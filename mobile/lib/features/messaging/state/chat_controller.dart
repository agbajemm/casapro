// ChatController (per channel): cursor history, an 8s after_id delta poll while
// the channel is open, optimistic send with Idempotency-Key reconciliation,
// reactions with per-user toggle, the read pointer + unread divider, edit inside
// the 15-min window, report, and the honest offline path (read-only cache with a
// "last synced as of" stamp). A non-member 403 is a client boundary, not a
// retry: [denied] latches and polling stops.
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../api/envelope.dart';
import '../../../api/idempotency.dart';
import '../models/channel.dart';
import '../models/message.dart';
import '../models/reactions.dart';
import '../models/results.dart';
import 'messaging_providers.dart';

/// The transient outcome of an edit attempt, surfaced to the composer.
enum EditOutcome { ok, windowClosed, failed }

class ChatState {
  const ChatState({
    this.channel,
    this.messages = const <Message>[],
    this.loadingInitial = true,
    this.loadingMore = false,
    this.sending = false,
    this.hasMore = false,
    this.nextCursor,
    this.error,
    this.denied = false,
    this.fromCache = false,
    this.lastSyncedAt,
    this.unreadBoundaryId,
    this.droppedMentionNames = const <String>[],
  });

  final Channel? channel;

  /// Ascending by id, including any local pending/failed bubbles at the tail.
  final List<Message> messages;
  final bool loadingInitial;
  final bool loadingMore;
  final bool sending;
  final bool hasMore;
  final String? nextCursor;
  final ApiErrorCode? error;

  /// True once a membership 403 is seen: the screen shows the denied boundary and
  /// stops all polling and retries (SECURITY.md F-mobile 7).
  final bool denied;

  /// True when the visible list came from the read-only offline cache.
  final bool fromCache;
  final DateTime? lastSyncedAt;

  /// The last-read message id captured at open, drawing the "new messages"
  /// divider above the first message newer than it.
  final int? unreadBoundaryId;

  /// Names the server dropped from the last send (not current co-members),
  /// surfaced once then cleared.
  final List<String> droppedMentionNames;

  bool get isEmpty => messages.isEmpty && !loadingInitial && error == null && !denied;
  bool get amChannelAdmin => channel?.amChannelAdmin ?? false;

  /// The newest confirmed (server) message id, for the after_id delta poll.
  int? get newestServerId {
    int? max;
    for (final Message m in messages) {
      if (m.isPending || m.isFailed) continue;
      if (max == null || m.id > max) max = m.id;
    }
    return max;
  }

  ChatState copyWith({
    Channel? channel,
    List<Message>? messages,
    bool? loadingInitial,
    bool? loadingMore,
    bool? sending,
    bool? hasMore,
    String? nextCursor,
    ApiErrorCode? error,
    bool clearError = false,
    bool? denied,
    bool? fromCache,
    DateTime? lastSyncedAt,
    int? unreadBoundaryId,
    bool clearBoundary = false,
    List<String>? droppedMentionNames,
  }) {
    return ChatState(
      channel: channel ?? this.channel,
      messages: messages ?? this.messages,
      loadingInitial: loadingInitial ?? this.loadingInitial,
      loadingMore: loadingMore ?? this.loadingMore,
      sending: sending ?? this.sending,
      hasMore: hasMore ?? this.hasMore,
      nextCursor: nextCursor ?? this.nextCursor,
      error: clearError ? null : (error ?? this.error),
      denied: denied ?? this.denied,
      fromCache: fromCache ?? this.fromCache,
      lastSyncedAt: lastSyncedAt ?? this.lastSyncedAt,
      unreadBoundaryId: clearBoundary ? null : (unreadBoundaryId ?? this.unreadBoundaryId),
      droppedMentionNames: droppedMentionNames ?? this.droppedMentionNames,
    );
  }
}

class ChatController extends Notifier<ChatState> {
  ChatController(this.channelId);

  /// The channel this controller drives (the family argument, passed via the
  /// constructor per the Riverpod 3 family-notifier contract).
  final int channelId;

  Timer? _poll;
  int get _channelId => channelId;

  @override
  ChatState build() {
    ref.onDispose(() => _poll?.cancel());
    return const ChatState();
  }

  // ---- Open / lifecycle ---------------------------------------------------

  /// Loads the channel detail + the first history page, sets the unread divider,
  /// advances the read pointer, warms the offline cache, and starts the 8s poll.
  Future<void> open() async {
    state = state.copyWith(loadingInitial: true, clearError: true);
    try {
      final Channel channel = await ref.read(messagingRepositoryProvider).channel(_channelId);
      final ApiListResponse<Message> page =
          await ref.read(messagingRepositoryProvider).history(_channelId);
      final List<Message> ascending = page.data.reversed.toList();
      state = state.copyWith(
        channel: channel,
        messages: ascending,
        loadingInitial: false,
        hasMore: page.hasMore,
        nextCursor: page.nextCursor,
        fromCache: false,
        lastSyncedAt: DateTime.now(),
        unreadBoundaryId: channel.myMembership?.lastReadMessageId,
        clearError: true,
      );
      await _cacheWrite();
      await _advanceReadToNewest();
      _startPoll();
    } on ApiException catch (e) {
      if (e.isForbidden) {
        // Non-member boundary: latch denied, do not retry.
        state = state.copyWith(loadingInitial: false, denied: true, error: e.code);
        return;
      }
      if (e.isOffline) {
        await _loadFromCache();
        return;
      }
      state = state.copyWith(loadingInitial: false, error: e.code);
    }
  }

  void _startPoll() {
    _poll?.cancel();
    _poll = Timer.periodic(const Duration(seconds: 8), (_) => pollDelta());
  }

  /// Pauses the poll (screen backgrounded / disposed).
  void pausePoll() {
    _poll?.cancel();
    _poll = null;
  }

  /// Resumes the poll if the channel is open and not denied.
  void resumePoll() {
    if (state.denied) return;
    _startPoll();
  }

  // ---- Delta poll (after_id, ascending) -----------------------------------

  Future<void> pollDelta() async {
    if (state.denied) return;
    final int? afterId = state.newestServerId;
    if (afterId == null) return;
    try {
      final List<Message> incoming =
          await ref.read(messagingRepositoryProvider).delta(_channelId, afterId: afterId);
      if (incoming.isEmpty) {
        if (state.fromCache || state.error != null) {
          state = state.copyWith(fromCache: false, lastSyncedAt: DateTime.now(), clearError: true);
        }
        return;
      }
      final List<Message> merged = _mergeServer(state.messages, incoming);
      state = state.copyWith(
        messages: merged,
        fromCache: false,
        lastSyncedAt: DateTime.now(),
        clearError: true,
      );
      await _cacheWrite();
      await _advanceReadToNewest();
    } on ApiException catch (e) {
      if (e.isForbidden) {
        pausePoll();
        state = state.copyWith(denied: true, error: e.code);
        return;
      }
      // Transient (offline): keep the list, stamp the error honestly.
      state = state.copyWith(error: e.code);
    }
  }

  // ---- History pagination -------------------------------------------------

  Future<void> loadMore() async {
    if (state.loadingMore || !state.hasMore || state.nextCursor == null || state.denied) return;
    state = state.copyWith(loadingMore: true);
    try {
      final ApiListResponse<Message> page =
          await ref.read(messagingRepositoryProvider).history(_channelId, cursor: state.nextCursor);
      final List<Message> older = page.data.reversed.toList();
      final List<Message> merged = _mergeServer(older, state.messages);
      state = state.copyWith(
        messages: merged,
        loadingMore: false,
        hasMore: page.hasMore,
        nextCursor: page.nextCursor,
      );
    } on ApiException catch (e) {
      state = state.copyWith(loadingMore: false, error: e.isForbidden ? e.code : e.code, denied: e.isForbidden ? true : null);
    }
  }

  // ---- Optimistic send + reconcile ---------------------------------------

  /// Sends [body] with structured [mentions]. Renders a pending bubble
  /// immediately (keyed by a fresh Idempotency-Key) and reconciles it against
  /// the server echo, deduping on the key. A retry of a failed bubble reuses the
  /// same key so the server replays rather than duplicates.
  Future<void> send({
    required String body,
    List<int> mentionUserIds = const <int>[],
    bool everyone = false,
    ReplyRef? replyTo,
  }) async {
    final String trimmed = body.trim();
    if (trimmed.isEmpty) return;
    final String clientKey = newIdempotencyKey();
    final Message pending = Message.pending(
      localId: _nextLocalId(),
      sender: ref.read(currentSenderProvider),
      body: trimmed,
      clientKey: clientKey,
      replyTo: replyTo,
      mentions: <Mention>[
        for (final int id in mentionUserIds) Mention(userId: id),
        if (everyone) const Mention(isEveryone: true),
      ],
    );
    state = state.copyWith(
      messages: <Message>[...state.messages, pending],
      sending: true,
      droppedMentionNames: const <String>[],
    );
    await _dispatch(pending, mentionUserIds: mentionUserIds, everyone: everyone, replyToId: replyTo?.id);
  }

  /// Retries a previously failed bubble with its original key.
  Future<void> retry(Message failed) async {
    if (failed.clientKey == null) return;
    final Message pending = failed.copyWith(sendState: MessageSendState.pending);
    state = state.copyWith(
      messages: <Message>[
        for (final Message m in state.messages) if (m.clientKey == failed.clientKey) pending else m,
      ],
      sending: true,
    );
    await _dispatch(
      pending,
      mentionUserIds: <int>[for (final Mention m in failed.mentions) if (m.userId != null) m.userId!],
      everyone: failed.mentions.any((Mention m) => m.isEveryone),
      replyToId: failed.replyTo?.id,
    );
  }

  Future<void> _dispatch(
    Message pending, {
    required List<int> mentionUserIds,
    required bool everyone,
    int? replyToId,
  }) async {
    try {
      final SendResult result = await ref.read(messagingRepositoryProvider).send(
            _channelId,
            body: pending.body,
            idempotencyKey: pending.clientKey!,
            mentionUserIds: mentionUserIds,
            everyone: everyone,
            replyToId: replyToId,
          );
      // Replace the pending bubble with the confirmed row, deduping on the key
      // and on the confirmed id (an 8s poll may have already merged the echo).
      final List<Message> next = <Message>[
        for (final Message m in state.messages)
          if (m.clientKey == pending.clientKey || (m.id == result.message.id && !m.isPending)) result.message else m,
      ];
      final List<Message> deduped = _dedupeById(next);
      state = state.copyWith(
        messages: deduped,
        sending: false,
        droppedMentionNames: _resolveDroppedNames(result.droppedMentions),
      );
      await _cacheWrite();
      await _advanceReadToNewest();
    } on ApiException catch (e) {
      if (e.isForbidden) {
        // A membership boundary hit mid-send: latch denied, drop the bubble.
        pausePoll();
        state = state.copyWith(
          messages: <Message>[for (final Message m in state.messages) if (m.clientKey != pending.clientKey) m],
          sending: false,
          denied: true,
          error: e.code,
        );
        return;
      }
      // Mark the bubble failed with a retriable affordance.
      state = state.copyWith(
        messages: <Message>[
          for (final Message m in state.messages)
            if (m.clientKey == pending.clientKey) m.copyWith(sendState: MessageSendState.failed) else m,
        ],
        sending: false,
        error: e.code,
      );
    }
  }

  // ---- Reactions (per-user toggle, optimistic) ----------------------------

  Future<void> toggleReaction(Message message, ReactionEmoji emoji) async {
    if (message.isPending || message.isFailed) return;
    bool had = false;
    for (final MessageReaction r in message.reactions) {
      if (r.emoji == emoji.wire) {
        had = r.me;
        break;
      }
    }
    // Optimistic update.
    state = state.copyWith(messages: _applyReaction(state.messages, message.id, emoji.wire, add: !had));
    try {
      if (had) {
        await ref.read(messagingRepositoryProvider).removeReaction(message.id, emoji: emoji.wire);
      } else {
        await ref.read(messagingRepositoryProvider).addReaction(message.id, emoji: emoji.wire);
      }
    } on ApiException catch (e) {
      // Revert on failure; latch denied on a membership boundary.
      state = state.copyWith(
        messages: _applyReaction(state.messages, message.id, emoji.wire, add: had),
        denied: e.isForbidden ? true : null,
        error: e.code,
      );
    }
  }

  // ---- Edit (15-min window) / delete / report -----------------------------

  Future<EditOutcome> edit(Message message, String body) async {
    final String trimmed = body.trim();
    if (trimmed.isEmpty || trimmed == message.body) return EditOutcome.ok;
    try {
      final Message updated = await ref.read(messagingRepositoryProvider).edit(message.id, body: trimmed);
      state = state.copyWith(
        messages: <Message>[for (final Message m in state.messages) if (m.id == updated.id) updated else m],
      );
      await _cacheWrite();
      return EditOutcome.ok;
    } on ApiException catch (e) {
      if (e.code == ApiErrorCode.conflict) return EditOutcome.windowClosed;
      return EditOutcome.failed;
    }
  }

  Future<void> deleteMessage(Message message) async {
    try {
      await ref.read(messagingRepositoryProvider).deleteMessage(message.id);
      state = state.copyWith(
        messages: <Message>[
          for (final Message m in state.messages)
            if (m.id == message.id) m.copyWith(deleted: true, body: '') else m,
        ],
      );
      await _cacheWrite();
    } on ApiException catch (e) {
      state = state.copyWith(error: e.code);
    }
  }

  Future<bool> report(Message message, String reason) async {
    try {
      await ref.read(messagingRepositoryProvider).report(message.id, reason: reason);
      return true;
    } on ApiException {
      return false;
    }
  }

  // ---- Mute ---------------------------------------------------------------

  Future<void> mute(MuteDuration duration) async {
    try {
      final DateTime? until =
          await ref.read(messagingRepositoryProvider).mute(_channelId, duration: duration.wire);
      final Channel? c = state.channel;
      if (c != null) {
        state = state.copyWith(channel: c.copyWith(mutedUntil: until, clearMute: until == null));
      }
    } on ApiException catch (e) {
      state = state.copyWith(error: e.code);
    }
  }

  /// Clears the surfaced dropped-mention notice once shown.
  void clearDroppedNotice() {
    if (state.droppedMentionNames.isEmpty) return;
    state = state.copyWith(droppedMentionNames: const <String>[]);
  }

  // ---- Internals ----------------------------------------------------------

  Future<void> _advanceReadToNewest() async {
    final int? newest = state.newestServerId;
    if (newest == null) return;
    final int? current = state.channel?.myMembership?.lastReadMessageId;
    if (current != null && current >= newest) return;
    try {
      await ref.read(messagingRepositoryProvider).advanceRead(_channelId, lastReadMessageId: newest);
    } on ApiException {
      // Non-fatal: the pointer advances again on the next open/poll.
    }
  }

  Future<void> _cacheWrite() async {
    final int userId = ref.read(currentUserIdProvider);
    if (userId == 0) return;
    await ref.read(messageCacheProvider).write(userId, _channelId, state.messages);
  }

  Future<void> _loadFromCache() async {
    final int userId = ref.read(currentUserIdProvider);
    final cached = userId == 0 ? null : await ref.read(messageCacheProvider).read(userId, _channelId);
    if (cached == null) {
      state = state.copyWith(loadingInitial: false, error: ApiErrorCode.offline, fromCache: false);
      return;
    }
    state = state.copyWith(
      messages: cached.value,
      loadingInitial: false,
      fromCache: true,
      lastSyncedAt: cached.cachedAt,
      error: ApiErrorCode.offline,
    );
  }

  List<String> _resolveDroppedNames(List<int> ids) {
    if (ids.isEmpty) return const <String>[];
    // We only have ids; render them as "@id" unless a known sender name matches.
    final Map<int, String> known = <int, String>{
      for (final Message m in state.messages) m.sender.userId: m.sender.name,
    };
    return <String>[for (final int id in ids) known[id] ?? 'user $id'];
  }

  int _nextLocalId() {
    int max = 0;
    for (final Message m in state.messages) {
      if (m.id > max) max = m.id;
    }
    // Local ids sit far above any server id so they never collide before ack.
    return (max < 1000000000 ? 1000000000 : max) + 1;
  }

  /// Merges server messages into [base] (both ascending), replacing by id and
  /// preserving any local pending/failed bubbles at the tail.
  List<Message> _mergeServer(List<Message> base, List<Message> incoming) {
    final Map<int, Message> byId = <int, Message>{};
    final List<Message> locals = <Message>[];
    for (final Message m in base) {
      if (m.isPending || m.isFailed) {
        locals.add(m);
      } else {
        byId[m.id] = m;
      }
    }
    for (final Message m in incoming) {
      byId[m.id] = m;
    }
    final List<Message> confirmed = byId.values.toList()..sort((Message a, Message b) => a.id.compareTo(b.id));
    return <Message>[...confirmed, ...locals];
  }

  List<Message> _dedupeById(List<Message> list) {
    final Map<int, Message> byId = <int, Message>{};
    final List<Message> locals = <Message>[];
    for (final Message m in list) {
      if (m.isPending || m.isFailed) {
        locals.add(m);
      } else {
        byId[m.id] = m;
      }
    }
    final List<Message> confirmed = byId.values.toList()..sort((Message a, Message b) => a.id.compareTo(b.id));
    return <Message>[...confirmed, ...locals];
  }

  List<Message> _applyReaction(List<Message> list, int messageId, String emoji, {required bool add}) {
    return <Message>[
      for (final Message m in list)
        if (m.id != messageId) m else m.copyWith(reactions: _toggle(m.reactions, emoji, add: add)),
    ];
  }

  List<MessageReaction> _toggle(List<MessageReaction> reactions, String emoji, {required bool add}) {
    final List<MessageReaction> out = <MessageReaction>[];
    bool found = false;
    for (final MessageReaction r in reactions) {
      if (r.emoji != emoji) {
        out.add(r);
        continue;
      }
      found = true;
      final int count = (r.count + (add ? 1 : -1)).clamp(0, 1 << 30);
      if (count > 0) out.add(r.copyWith(count: count, me: add));
    }
    if (!found && add) {
      out.add(MessageReaction(emoji: emoji, count: 1, me: true));
    }
    return out;
  }
}

final chatControllerProvider =
    NotifierProvider.family<ChatController, ChatState, int>(ChatController.new);
