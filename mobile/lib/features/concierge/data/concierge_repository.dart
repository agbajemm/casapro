// ConciergeRepository: the authenticated AI surface (ai.md). It creates and
// reads conversations, reads `GET /ai/status`, and streams a message reply as
// chunked-HTTP SSE over the shared authenticated client.
//
// Degraded states are HTTP 200 with `data.status` and are NEVER errors
// (CONVENTIONS.md): the disabled / deferred shapes are surfaced as data so the
// UI renders the "Connect CasaPro Intelligence" state. `429 throttled` is the
// only genuine send error, surfaced as an [SseError] so the chat shows it inline.
//
// The SSE byte source is injectable ([SseByteSource]) so a mocked stream drives
// the same real [parseSse] path in tests, with no live ANTHROPIC key required.
import 'package:dio/dio.dart';

import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import '../models/concierge_models.dart';
import 'sse.dart';

/// Opens the raw byte stream for a message send. The default uses dio's chunked
/// response; tests inject canned bytes.
typedef SseByteSource = Future<Stream<List<int>>> Function(String path, Map<String, dynamic> body);

/// The outcome of creating a conversation: a live conversation, or a degraded
/// status (disabled / deferred) when AI is off.
class ConversationOrStatus {
  const ConversationOrStatus({this.conversation, this.status});
  final AiConversation? conversation;
  final AiStatus? status;

  bool get isDegraded => conversation == null;
}

class ConciergeRepository {
  // ignore: prefer_initializing_formals
  ConciergeRepository(this._client, {SseByteSource? sseSource}) : _sseSource = sseSource;

  final ApiClient _client;
  final SseByteSource? _sseSource;

  /// `GET /ai/status`. Fails safe to the disabled state so a status outage never
  /// blocks the connect card from rendering.
  Future<AiStatus> status() async {
    final ApiResponse<AiStatus> res = await _client.getObject<AiStatus>('/ai/status', AiStatus.fromJson);
    return res.data;
  }

  /// `POST /ai/conversations {surface}`. When AI is disabled the server returns
  /// the degraded 200 shape, surfaced here as a status rather than a conversation.
  Future<ConversationOrStatus> createConversation({String surface = 'concierge'}) async {
    final ApiResponse<Map<String, dynamic>> res = await _client.post<Map<String, dynamic>>(
      '/ai/conversations',
      (Map<String, dynamic> json) => json,
      body: <String, dynamic>{'surface': surface},
    );
    final Map<String, dynamic> data = res.data;
    final Object? status = data['status'];
    if (status == 'disabled' || status == 'deferred') {
      return ConversationOrStatus(status: AiStatus.fromJson(data));
    }
    return ConversationOrStatus(conversation: AiConversation.fromJson(data));
  }

  /// `GET /ai/conversations` (the caller's own concierge conversations).
  Future<List<AiConversation>> conversations({String surface = 'concierge'}) async {
    final ApiListResponse<AiConversation> res = await _client.getList<AiConversation>(
      '/ai/conversations',
      AiConversation.fromJson,
      query: <String, dynamic>{'surface': surface},
    );
    return res.data;
  }

  /// `GET /ai/conversations/{id}` (detail with message history + tool activity).
  Future<List<ChatMessage>> history(int conversationId) async {
    final ApiResponse<Map<String, dynamic>> res = await _client.getObject<Map<String, dynamic>>(
      '/ai/conversations/$conversationId',
      (Map<String, dynamic> json) => json,
    );
    final Object? messages = res.data['messages'];
    if (messages is List) {
      return <ChatMessage>[
        for (final Object? m in messages)
          ChatMessage.fromJson(m is Map ? m.cast<String, dynamic>() : <String, dynamic>{}),
      ];
    }
    return const <ChatMessage>[];
  }

  /// `POST /ai/conversations/{id}/messages` streamed as SSE (throttle.ai). Yields
  /// typed frames as they arrive; a 429 becomes an [SseError], connectivity
  /// failures become an offline [SseError]. Never throws for a degraded state.
  Stream<SseEvent> sendMessage(int conversationId, String content) async* {
    final String path = '/ai/conversations/$conversationId/messages';
    final Map<String, dynamic> body = <String, dynamic>{'content': content};

    final SseByteSource? source = _sseSource;
    if (source != null) {
      yield* parseSse(await source(path, body));
      return;
    }

    try {
      final Response<ResponseBody> res = await _client.raw.post<ResponseBody>(
        path,
        data: body,
        options: Options(
          responseType: ResponseType.stream,
          headers: <String, dynamic>{'Accept': 'text/event-stream'},
        ),
      );
      final ResponseBody? stream = res.data;
      if (stream == null) {
        yield const SseError(code: 'server_error', message: 'The concierge sent an empty reply.');
        return;
      }
      yield* parseSse(stream.stream);
    } on DioException catch (e) {
      final int? statusCode = e.response?.statusCode;
      if (statusCode == 429) {
        yield const SseError(code: 'throttled', message: 'You are sending messages too quickly. Give it a moment.');
      } else if (_isOffline(e)) {
        yield const SseError(code: 'offline', message: 'You appear to be offline. Check your connection and try again.');
      } else {
        yield const SseError(code: 'server_error', message: 'We could not reach the concierge. Please try again.');
      }
    }
  }

  bool _isOffline(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionError:
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return true;
      case DioExceptionType.badResponse:
      case DioExceptionType.cancel:
      case DioExceptionType.badCertificate:
      case DioExceptionType.transformTimeout:
      case DioExceptionType.unknown:
        return false;
    }
  }
}
