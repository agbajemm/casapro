// ChannelListController: loads GET /channels (mine, with unread counts) and
// polls it every 30s for badge counts (CONVENTIONS delta polling). One-tap mute
// from the list/header updates a single row optimistically then confirms.
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../models/channel.dart';
import 'messaging_providers.dart';

class ChannelListState {
  const ChannelListState({
    this.channels = const <Channel>[],
    this.loading = false,
    this.error,
    this.lastSyncedAt,
  });

  final List<Channel> channels;
  final bool loading;
  final ApiErrorCode? error;
  final DateTime? lastSyncedAt;

  bool get isEmpty => channels.isEmpty && !loading && error == null;
  bool get isOfflineWithNothing => error == ApiErrorCode.offline && channels.isEmpty;

  ChannelListState copyWith({
    List<Channel>? channels,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
    DateTime? lastSyncedAt,
  }) {
    return ChannelListState(
      channels: channels ?? this.channels,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
      lastSyncedAt: lastSyncedAt ?? this.lastSyncedAt,
    );
  }
}

class ChannelListController extends Notifier<ChannelListState> {
  Timer? _timer;

  @override
  ChannelListState build() {
    ref.onDispose(() => _timer?.cancel());
    return const ChannelListState();
  }

  /// Loads the list and starts the 30s badge poll.
  Future<void> start() async {
    await load(initial: true);
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 30), (_) => load());
  }

  void stop() {
    _timer?.cancel();
    _timer = null;
  }

  Future<void> load({bool initial = false}) async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final List<Channel> channels = await ref.read(messagingRepositoryProvider).listChannels();
      channels.sort(_byRecency);
      state = ChannelListState(
        channels: channels,
        loading: false,
        lastSyncedAt: DateTime.now(),
      );
    } on ApiException catch (e) {
      // Keep any channels we already have; surface the error honestly (never a
      // silent stale read).
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  /// One-tap mute from the list. Optimistically flips the row, then confirms.
  Future<void> mute(int channelId, MuteDuration duration) async {
    final List<Channel> before = state.channels;
    try {
      final DateTime? until =
          await ref.read(messagingRepositoryProvider).mute(channelId, duration: duration.wire);
      state = state.copyWith(
        channels: <Channel>[
          for (final Channel c in before)
            if (c.id == channelId) c.copyWith(mutedUntil: until, clearMute: until == null) else c,
        ],
      );
    } on ApiException {
      // Reload to reflect the true server state on failure.
      await load();
    }
  }

  int _byRecency(Channel a, Channel b) {
    // Official channels first, then by most-recent activity.
    if (a.official != b.official) return a.official ? -1 : 1;
    final DateTime? at = a.lastMessageAt;
    final DateTime? bt = b.lastMessageAt;
    if (at == null && bt == null) return a.name.compareTo(b.name);
    if (at == null) return 1;
    if (bt == null) return -1;
    return bt.compareTo(at);
  }
}

final channelListControllerProvider =
    NotifierProvider<ChannelListController, ChannelListState>(ChannelListController.new);
