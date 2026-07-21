// NotificationsController: 30s polling of the unread count and an after_id delta
// merge (core.md 5, CONVENTIONS.md Realtime). Honest empty state is rendered by
// the screen from [NotificationsState.isEmpty]. Polling only runs while there is
// a session and pauses when the app backgrounds (started/stopped by the shell).
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../api/api_error.dart';
import '../../api/envelope.dart';
import '../../api/models/notification.dart';
import '../config/providers.dart';
import 'notifications_repository.dart';

final notificationsRepositoryProvider = Provider<NotificationsRepository>(
  (Ref ref) => NotificationsRepository(ref.watch(apiClientProvider)),
);

class NotificationsState {
  const NotificationsState({
    this.items = const <NotificationItem>[],
    this.unreadCount = 0,
    this.loading = false,
    this.error,
    this.lastSyncedAt,
  });

  final List<NotificationItem> items;
  final int unreadCount;
  final bool loading;
  final ApiErrorCode? error;

  /// When the list was last successfully refreshed (offline honesty).
  final DateTime? lastSyncedAt;

  bool get isEmpty => items.isEmpty && !loading && error == null;

  int? get _maxId => items.isEmpty ? null : items.map((NotificationItem n) => n.id).reduce((int a, int b) => a > b ? a : b);
  int? get latestId => _maxId;

  NotificationsState copyWith({
    List<NotificationItem>? items,
    int? unreadCount,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    DateTime? lastSyncedAt,
  }) {
    return NotificationsState(
      items: items ?? this.items,
      unreadCount: unreadCount ?? this.unreadCount,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      lastSyncedAt: lastSyncedAt ?? this.lastSyncedAt,
    );
  }
}

class NotificationsController extends Notifier<NotificationsState> {
  Timer? _timer;

  NotificationsRepository get _repo => ref.read(notificationsRepositoryProvider);

  @override
  NotificationsState build() {
    ref.onDispose(() => _timer?.cancel());
    return const NotificationsState();
  }

  /// Loads the initial page and starts the 30s poll.
  Future<void> start() async {
    await refresh(initial: true);
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 30), (_) => _poll());
  }

  void stop() {
    _timer?.cancel();
    _timer = null;
  }

  /// Full or delta refresh. [initial] loads the first page; otherwise it fetches
  /// rows after the newest known id and merges ascending.
  Future<void> refresh({bool initial = false}) async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final int? afterId = initial ? null : state.latestId;
      final ApiListResponse<NotificationItem> page = await _repo.list(afterId: afterId);
      final List<NotificationItem> merged = _merge(state.items, page.data, replace: initial);
      state = state.copyWith(
        items: merged,
        unreadCount: page.unreadCount ?? state.unreadCount,
        loading: false,
        lastSyncedAt: DateTime.now(),
        clearError: true,
      );
    } on ApiException catch (e) {
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  /// Lightweight poll: refresh the unread count, and pull deltas when it grew.
  Future<void> _poll() async {
    try {
      final int count = await _repo.unreadCount();
      if (count != state.unreadCount) {
        state = state.copyWith(unreadCount: count);
        await refresh();
      }
    } on ApiException catch (e) {
      state = state.copyWith(error: e.code);
    }
  }

  Future<void> markRead(int id) async {
    // Optimistic: flip locally, then confirm.
    final List<NotificationItem> next = <NotificationItem>[
      for (final NotificationItem n in state.items)
        n.id == id ? n.copyWith(readAt: DateTime.now()) : n,
    ];
    final int unread = next.where((NotificationItem n) => n.isUnread).length;
    state = state.copyWith(items: next, unreadCount: unread);
    try {
      await _repo.markRead(id);
    } on ApiException {
      await refresh();
    }
  }

  List<NotificationItem> _merge(
    List<NotificationItem> existing,
    List<NotificationItem> incoming, {
    required bool replace,
  }) {
    final Map<int, NotificationItem> byId = <int, NotificationItem>{
      if (!replace)
        for (final NotificationItem n in existing) n.id: n,
      for (final NotificationItem n in incoming) n.id: n,
    };
    final List<NotificationItem> out = byId.values.toList()
      ..sort((NotificationItem a, NotificationItem b) => b.id.compareTo(a.id));
    return out; // newest first for display
  }
}

final notificationsControllerProvider =
    NotifierProvider<NotificationsController, NotificationsState>(NotificationsController.new);
