// Server-Sent Events for the AI concierge (CONVENTIONS.md SSE format). The
// stream is consumed over the authenticated client as chunked HTTP; this parser
// turns a raw byte stream into typed [SseEvent]s. Partial data is only ever
// surfaced as text, never evaluated (SECURITY.md F-mobile 16).
//
// The frame format is exactly:
//
//   event: delta
//   data: {"text": "..."}
//
//   event: tool
//   data: {"name": "...", "status": "running|done"}
//
//   event: done
//   data: {"usage": {...}, "message_id": "...", "deep_link": "route-or-null"}
//
//   event: error
//   data: {"code": "...", "message": "..."}
import 'dart:convert';

/// A parsed SSE frame.
sealed class SseEvent {
  const SseEvent();
}

/// `event: delta` - append [text] to the streaming assistant turn.
class SseDelta extends SseEvent {
  const SseDelta(this.text);
  final String text;
}

/// `event: tool` - coarse tool activity (name + running/done).
class SseTool extends SseEvent {
  const SseTool({required this.name, required this.status});
  final String name;
  final String status; // running | done
}

/// `event: done` - finalize with usage, the stored message id and an optional
/// deep link (a route key or path) for a money-moving intent.
class SseDone extends SseEvent {
  const SseDone({this.inputTokens, this.outputTokens, this.messageId, this.deepLink});
  final int? inputTokens;
  final int? outputTokens;
  final String? messageId;
  final String? deepLink;
}

/// `event: error` - a canonical error code surfaced mid-stream (e.g. throttled).
class SseError extends SseEvent {
  const SseError({required this.code, required this.message});
  final String code;
  final String message;
}

/// A degraded response delivered as JSON (not SSE): `data.status` is disabled /
/// deferred. The message POST can return this HTTP-200 shape instead of a stream.
class SseDisabled extends SseEvent {
  const SseDisabled({required this.status, this.message, this.cta});
  final String status;
  final String? message;
  final String? cta;
}

/// Transforms a raw byte stream of `text/event-stream` into [SseEvent]s.
///
/// Tolerant to chunk boundaries splitting a frame: bytes are buffered and frames
/// are only emitted on a blank-line delimiter. If the very first payload is a
/// JSON object with a `data.status` (the degraded shape), a single [SseDisabled]
/// is emitted instead (some servers answer the message POST with the degraded
/// JSON body rather than a stream).
Stream<SseEvent> parseSse(Stream<List<int>> bytes) async* {
  final StringBuffer buffer = StringBuffer();
  bool sawEvent = false;
  bool checkedJson = false;

  await for (final List<int> chunk in bytes) {
    buffer.write(utf8.decode(chunk, allowMalformed: true));
    String content = buffer.toString();

    // One-time peek: a degraded JSON body (not an event stream).
    if (!checkedJson && !sawEvent) {
      final String trimmed = content.trimLeft();
      if (trimmed.startsWith('{')) {
        final SseEvent? disabled = _tryDegraded(trimmed);
        if (disabled != null) {
          yield disabled;
          return;
        }
      }
      // Only lock the JSON check once we have seen a frame boundary or an event
      // line, so a slow first chunk is not misclassified.
      if (content.contains('\n\n') || content.contains('event:')) checkedJson = true;
    }

    int idx;
    while ((idx = content.indexOf('\n\n')) != -1) {
      final String frame = content.substring(0, idx);
      content = content.substring(idx + 2);
      final SseEvent? event = _parseFrame(frame);
      if (event != null) {
        sawEvent = true;
        yield event;
      }
    }
    buffer
      ..clear()
      ..write(content);
  }

  // Flush a trailing frame with no terminating blank line.
  final String tail = buffer.toString().trim();
  if (tail.isNotEmpty) {
    final SseEvent? event = _parseFrame(tail);
    if (event != null) yield event;
  }
}

SseEvent? _parseFrame(String frame) {
  String? event;
  final StringBuffer data = StringBuffer();
  for (final String rawLine in frame.split('\n')) {
    final String line = rawLine.trimRight();
    if (line.isEmpty || line.startsWith(':')) continue;
    if (line.startsWith('event:')) {
      event = line.substring(6).trim();
    } else if (line.startsWith('data:')) {
      data.write(line.substring(5).trimLeft());
    }
  }
  final String payload = data.toString();
  if (event == null && payload.isEmpty) return null;

  final Map<String, dynamic> json = _tryJson(payload);
  switch (event) {
    case 'delta':
      return SseDelta(json['text'] as String? ?? '');
    case 'tool':
      return SseTool(
        name: json['name'] as String? ?? '',
        status: json['status'] as String? ?? 'running',
      );
    case 'done':
      final Map<String, dynamic> usage = _asMap(json['usage']);
      return SseDone(
        inputTokens: (usage['input_tokens'] as num?)?.toInt(),
        outputTokens: (usage['output_tokens'] as num?)?.toInt(),
        messageId: json['message_id'] as String?,
        deepLink: json['deep_link'] as String?,
      );
    case 'error':
      return SseError(
        code: json['code'] as String? ?? 'server_error',
        message: json['message'] as String? ?? 'Something went wrong.',
      );
    default:
      return null;
  }
}

SseEvent? _tryDegraded(String body) {
  final Map<String, dynamic> json = _tryJson(body);
  final Object? data = json['data'];
  final Map<String, dynamic> node = data is Map ? _asMap(data) : json;
  final Object? status = node['status'];
  if (status is String && (status == 'disabled' || status == 'deferred')) {
    return SseDisabled(
      status: status,
      message: node['message'] as String?,
      cta: node['cta'] as String?,
    );
  }
  return null;
}

Map<String, dynamic> _tryJson(String s) {
  if (s.isEmpty) return <String, dynamic>{};
  try {
    final Object? decoded = jsonDecode(s);
    return decoded is Map ? _asMap(decoded) : <String, dynamic>{};
  } catch (_) {
    return <String, dynamic>{};
  }
}

Map<String, dynamic> _asMap(Object? value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return value.map((Object? k, Object? v) => MapEntry<String, dynamic>('$k', v));
  return <String, dynamic>{};
}
