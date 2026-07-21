// SSE frame parsing (CONVENTIONS.md): delta / tool / done / error, plus the
// degraded JSON body, and resilience to chunk boundaries splitting a frame.
import 'dart:convert';

import 'package:casapro_app/features/concierge/data/sse.dart';
import 'package:flutter_test/flutter_test.dart';

Stream<List<int>> _bytes(List<String> chunks) async* {
  for (final String c in chunks) {
    yield utf8.encode(c);
  }
}

void main() {
  test('parses a full delta / tool / done exchange', () async {
    const String stream = 'event: delta\n'
        'data: {"text": "Sure, minting a single-day access code"}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "create_access_code", "status": "running"}\n'
        '\n'
        'event: tool\n'
        'data: {"name": "create_access_code", "status": "done"}\n'
        '\n'
        'event: delta\n'
        'data: {"text": " Here it is: 480912."}\n'
        '\n'
        'event: done\n'
        'data: {"usage": {"input_tokens": 1420, "output_tokens": 88}, "message_id": "am_5602"}\n'
        '\n';

    final List<SseEvent> events = await parseSse(_bytes(<String>[stream])).toList();
    expect(events.whereType<SseDelta>().map((SseDelta e) => e.text).toList(), <String>[
      'Sure, minting a single-day access code',
      ' Here it is: 480912.',
    ]);
    final List<SseTool> tools = events.whereType<SseTool>().toList();
    expect(tools.map((SseTool t) => t.status).toList(), <String>['running', 'done']);
    final SseDone done = events.whereType<SseDone>().single;
    expect(done.messageId, 'am_5602');
    expect(done.outputTokens, 88);
    expect(done.deepLink, isNull);
  });

  test('surfaces a done.deep_link for a money-moving intent', () async {
    const String stream = 'event: delta\n'
        'data: {"text": "You owe 120,000 naira."}\n'
        '\n'
        'event: done\n'
        'data: {"usage": {"input_tokens": 900, "output_tokens": 64}, "message_id": "am_5610", "deep_link": "/billing/invoices/8841/pay"}\n'
        '\n';
    final List<SseEvent> events = await parseSse(_bytes(<String>[stream])).toList();
    expect(events.whereType<SseDone>().single.deepLink, '/billing/invoices/8841/pay');
  });

  test('surfaces an error frame with its code', () async {
    const String stream = 'event: error\n'
        'data: {"code": "throttled", "message": "Slow down a moment."}\n'
        '\n';
    final SseError err = (await parseSse(_bytes(<String>[stream])).toList()).whereType<SseError>().single;
    expect(err.code, 'throttled');
    expect(err.message, 'Slow down a moment.');
  });

  test('reassembles frames split across chunk boundaries', () async {
    final List<String> chunks = <String>[
      'event: del',
      'ta\ndata: {"text": "hel',
      'lo"}\n\nevent: done\ndata: {"message_id": "am_1"}\n\n',
    ];
    final List<SseEvent> events = await parseSse(_bytes(chunks)).toList();
    expect(events.whereType<SseDelta>().single.text, 'hello');
    expect(events.whereType<SseDone>().single.messageId, 'am_1');
  });

  test('treats a degraded JSON body as an SseDisabled, not a stream', () async {
    const String body =
        '{"data": {"status": "disabled", "message": "Connect CasaPro Intelligence to enable AI features.", "cta": "Connect CasaPro Intelligence"}}';
    final List<SseEvent> events = await parseSse(_bytes(<String>[body])).toList();
    final SseDisabled disabled = events.whereType<SseDisabled>().single;
    expect(disabled.status, 'disabled');
    expect(disabled.cta, 'Connect CasaPro Intelligence');
  });
}
