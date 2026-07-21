// ChannelPrefsController: the per-channel notification levels (quiet-by-default,
// messaging.md channel scopes). Consumes the live tenant-scoped sub-resource
// /me/notification-preferences/channels (see docs/qa/REQUESTS.md for the drift
// from the documented base-endpoint shape). Mute lives on the chat/list header;
// this surface owns the new-message level per channel.
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../models/channel.dart';
import '../models/results.dart';
import 'messaging_providers.dart';

class ChannelPrefsState {
  const ChannelPrefsState({
    this.levels = const <int, ChannelNotifyLevel>{},
    this.loading = false,
    this.error,
  });

  /// Per-channel new-message level.
  final Map<int, ChannelNotifyLevel> levels;
  final bool loading;
  final ApiErrorCode? error;

  ChannelPrefsState copyWith({
    Map<int, ChannelNotifyLevel>? levels,
    bool? loading,
    ApiErrorCode? error,
    bool clearError = false,
  }) {
    return ChannelPrefsState(
      levels: levels ?? this.levels,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class ChannelPrefsController extends Notifier<ChannelPrefsState> {
  @override
  ChannelPrefsState build() => const ChannelPrefsState();

  Future<void> load() async {
    state = state.copyWith(loading: true, clearError: true);
    try {
      final Map<int, ChannelPrefs> prefs =
          await ref.read(messagingRepositoryProvider).channelPreferences();
      state = ChannelPrefsState(
        levels: <int, ChannelNotifyLevel>{
          for (final MapEntry<int, ChannelPrefs> e in prefs.entries)
            e.key: ChannelNotifyLevel.fromWire(e.value.newMessages),
        },
        loading: false,
      );
    } on ApiException catch (e) {
      state = state.copyWith(loading: false, error: e.code);
    }
  }

  /// Optimistically sets a channel's level then confirms with the server.
  Future<void> setLevel(int channelId, ChannelNotifyLevel level) async {
    final Map<int, ChannelNotifyLevel> before = state.levels;
    state = state.copyWith(
      levels: <int, ChannelNotifyLevel>{...before, channelId: level},
      clearError: true,
    );
    try {
      await ref.read(messagingRepositoryProvider).setChannelNotifyLevel(channelId, newMessages: level.wire);
    } on ApiException catch (e) {
      state = state.copyWith(levels: before, error: e.code);
    }
  }
}

final channelPrefsControllerProvider =
    NotifierProvider<ChannelPrefsController, ChannelPrefsState>(ChannelPrefsController.new);
