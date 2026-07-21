// ConciergeController: owns a concierge conversation and its streaming turns.
//
// On open it reads AI status and creates (or attaches to) a conversation. A send
// appends the user turn plus a streaming assistant turn, then consumes the SSE
// frames: delta appends text, tool updates the coarse activity chips, done
// finalizes with usage + an optional deep link, error surfaces the code. A
// disabled / deferred response flips the whole surface to the connect state
// (never an error, CONVENTIONS.md).
import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import '../data/concierge_repository.dart';
import '../data/sse.dart';
import '../models/concierge_models.dart';

enum ConciergePhase { loading, ready, disabled, error }

class ConciergeState {
  const ConciergeState({
    this.phase = ConciergePhase.loading,
    this.status = AiStatus.disabledFallback,
    this.conversation,
    this.messages = const <ChatMessage>[],
    this.sending = false,
    this.sendError,
    this.loadError,
  });

  final ConciergePhase phase;
  final AiStatus status;
  final AiConversation? conversation;
  final List<ChatMessage> messages;
  final bool sending;

  /// A per-send error (throttled / offline / server), shown inline, not fatal.
  final String? sendError;

  /// A fatal load error (status/create failed for a non-degraded reason).
  final String? loadError;

  bool get canSend => phase == ConciergePhase.ready && !sending;

  ConciergeState copyWith({
    ConciergePhase? phase,
    AiStatus? status,
    AiConversation? conversation,
    List<ChatMessage>? messages,
    bool? sending,
    String? sendError,
    String? loadError,
    bool clearSendError = false,
    bool clearLoadError = false,
  }) {
    return ConciergeState(
      phase: phase ?? this.phase,
      status: status ?? this.status,
      conversation: conversation ?? this.conversation,
      messages: messages ?? this.messages,
      sending: sending ?? this.sending,
      sendError: clearSendError ? null : (sendError ?? this.sendError),
      loadError: clearLoadError ? null : (loadError ?? this.loadError),
    );
  }
}

class ConciergeController extends Notifier<ConciergeState> {
  ConciergeRepository get _repo => ref.read(conciergeRepositoryProvider);
  StreamSubscription<SseEvent>? _sub;

  @override
  ConciergeState build() {
    ref.onDispose(() => _sub?.cancel());
    return const ConciergeState();
  }

  /// Reads AI status and opens a conversation. Renders the connect card when AI
  /// is disabled or deferred; otherwise lands ready to chat.
  Future<void> init() async {
    state = state.copyWith(phase: ConciergePhase.loading, clearLoadError: true);
    try {
      final AiStatus status = await _repo.status();
      if (!status.availability.canChat) {
        state = state.copyWith(phase: ConciergePhase.disabled, status: status);
        return;
      }
      final ConversationOrStatus created = await _repo.createConversation();
      if (created.isDegraded) {
        state = state.copyWith(
          phase: ConciergePhase.disabled,
          status: created.status ?? AiStatus.disabledFallback,
        );
        return;
      }
      state = state.copyWith(
        phase: ConciergePhase.ready,
        status: status,
        conversation: created.conversation,
        messages: const <ChatMessage>[],
      );
    } on ApiException catch (e) {
      // A hard failure to reach status/create: a designed error state with retry,
      // not the connect card (which would misrepresent an outage as "no key").
      state = state.copyWith(phase: ConciergePhase.error, loadError: e.message);
    }
  }

  /// Sends [content] and streams the reply. No-op when not ready or already
  /// sending, or when the text is blank.
  Future<void> send(String content) async {
    final String text = content.trim();
    final AiConversation? conversation = state.conversation;
    if (text.isEmpty || conversation == null || state.sending) return;

    final List<ChatMessage> next = <ChatMessage>[
      ...state.messages,
      ChatMessage(role: ChatRole.user, text: text),
      const ChatMessage(role: ChatRole.assistant, text: '', streaming: true),
    ];
    state = state.copyWith(messages: next, sending: true, clearSendError: true);

    final int assistantIndex = next.length - 1;
    final Completer<void> done = Completer<void>();

    await _sub?.cancel();
    _sub = _repo.sendMessage(conversation.id, text).listen(
      (SseEvent event) => _onEvent(event, assistantIndex),
      onError: (Object error) {
        _finishAssistant(assistantIndex);
        state = state.copyWith(sending: false, sendError: 'The concierge reply was interrupted. Please try again.');
        if (!done.isCompleted) done.complete();
      },
      onDone: () {
        _finishAssistant(assistantIndex);
        state = state.copyWith(sending: false);
        if (!done.isCompleted) done.complete();
      },
      cancelOnError: true,
    );

    return done.future;
  }

  /// Cancels any in-flight stream (called when the screen backgrounds/closes so
  /// the SSE stream closes on background, SECURITY.md F-mobile 16).
  void cancelStream() {
    _sub?.cancel();
    _sub = null;
    if (state.sending) {
      state = state.copyWith(sending: false);
    }
  }

  void _onEvent(SseEvent event, int assistantIndex) {
    switch (event) {
      case SseDelta(:final String text):
        _updateAssistant(assistantIndex, (ChatMessage m) => m.copyWith(text: m.text + text));
      case SseTool(:final String name, :final String status):
        _updateAssistant(assistantIndex, (ChatMessage m) {
          final List<ToolActivity> tools = <ToolActivity>[...m.tools];
          final int idx = tools.indexWhere((ToolActivity t) => t.name == name);
          if (idx == -1) {
            tools.add(ToolActivity(name: name, status: status));
          } else {
            tools[idx] = tools[idx].copyWith(status: status);
          }
          return m.copyWith(tools: tools);
        });
      case SseDone(:final String? messageId, :final String? deepLink):
        _updateAssistant(assistantIndex, (ChatMessage m) => m.copyWith(
              id: messageId,
              deepLink: deepLink,
              streaming: false,
            ));
      case SseError(:final String message):
        _finishAssistant(assistantIndex);
        state = state.copyWith(sendError: message);
      case SseDisabled(:final String status, :final String? message, :final String? cta):
        _finishAssistant(assistantIndex);
        state = state.copyWith(
          phase: ConciergePhase.disabled,
          status: AiStatus(
            availability: status == 'deferred' ? AiAvailability.deferred : AiAvailability.disabled,
            message: message,
            cta: cta,
          ),
        );
    }
  }

  void _updateAssistant(int index, ChatMessage Function(ChatMessage) update) {
    final List<ChatMessage> messages = <ChatMessage>[...state.messages];
    if (index < 0 || index >= messages.length) return;
    messages[index] = update(messages[index]);
    state = state.copyWith(messages: messages);
  }

  void _finishAssistant(int index) {
    _updateAssistant(index, (ChatMessage m) => m.streaming ? m.copyWith(streaming: false) : m);
  }
}

/// The concierge repository over the shared authenticated client (real dio SSE).
final conciergeRepositoryProvider = Provider<ConciergeRepository>(
  (Ref ref) => ConciergeRepository(ref.watch(apiClientProvider)),
);

/// The concierge conversation controller.
final conciergeControllerProvider =
    NotifierProvider<ConciergeController, ConciergeState>(ConciergeController.new);
