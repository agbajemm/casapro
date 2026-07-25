// SosRepository contract tests (Q3-MOB-001, access.md 2.6 / 3.7). The repository
// must POST to /sos with the panic payload shape and surface success and failure
// honestly. A capturing HttpClientAdapter records the exact serialized request
// and hands back a canned envelope, so the real ApiClient parse path is exercised
// end to end without a network.
import 'dart:convert';
import 'dart:typed_data';

import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/features/resident/sos/sos_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

/// Captures the outgoing request and replays a canned response (or a canned
/// DioException) so the ApiClient envelope + error mapping run for real.
class _CapturingAdapter implements HttpClientAdapter {
  _CapturingAdapter({
    this.statusCode = 201,
    Map<String, dynamic>? responseJson,
    this.errorType,
  }) : responseJson = responseJson ?? const <String, dynamic>{};

  final int statusCode;
  final Map<String, dynamic> responseJson;
  final DioExceptionType? errorType;

  RequestOptions? captured;
  String? capturedBody;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    captured = options;
    if (requestStream != null) {
      final List<int> bytes = <int>[];
      await for (final Uint8List chunk in requestStream) {
        bytes.addAll(chunk);
      }
      capturedBody = utf8.decode(bytes);
    }
    if (errorType != null) {
      throw DioException(requestOptions: options, type: errorType!);
    }
    return ResponseBody.fromString(
      jsonEncode(responseJson),
      statusCode,
      headers: <String, List<String>>{
        Headers.contentTypeHeader: <String>[Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

ApiClient _client(_CapturingAdapter adapter) {
  final Dio dio = Dio();
  dio.httpClientAdapter = adapter;
  return ApiClient(
    config: ApiConfig.fromEnvironment(),
    session: () => const AnonymousSession(),
    dio: dio,
  );
}

Map<String, dynamic> _raisedEnvelope() => <String, dynamic>{
      'data': <String, dynamic>{
        'sos_id': 7701,
        'status': 'raised',
        'raised_at': '2026-07-20T14:12:00Z',
      },
    };

void main() {
  test('raise POSTs to /sos with the default panic payload and parses the result',
      () async {
    final _CapturingAdapter adapter = _CapturingAdapter(responseJson: _raisedEnvelope());
    final SosRepository repo = SosRepository(_client(adapter));

    final SosResult result = await repo.raise();

    // Correct verb and contract path (access.md 2.6: POST /sos).
    expect(adapter.captured!.method, 'POST');
    expect(adapter.captured!.path, '/sos');
    expect(adapter.captured!.uri.path, '/api/v1/sos');

    // Payload shape: kind is the panic default; no note key when none supplied.
    final Map<String, dynamic> body =
        jsonDecode(adapter.capturedBody!) as Map<String, dynamic>;
    expect(body['kind'], 'panic');
    expect(body.containsKey('note'), isFalse);

    // Success is surfaced honestly from the envelope (access.md 3.7).
    expect(result.sosId, 7701);
    expect(result.status, 'raised');
    expect(result.raisedAt, DateTime.utc(2026, 7, 20, 14, 12));
  });

  test('raise forwards a non-empty note but omits an empty one', () async {
    final _CapturingAdapter withNote = _CapturingAdapter(responseJson: _raisedEnvelope());
    await SosRepository(_client(withNote)).raise(note: 'Intruder at Gate 2');
    final Map<String, dynamic> withBody =
        jsonDecode(withNote.capturedBody!) as Map<String, dynamic>;
    expect(withBody['note'], 'Intruder at Gate 2');
    expect(withBody['kind'], 'panic');

    final _CapturingAdapter emptyNote = _CapturingAdapter(responseJson: _raisedEnvelope());
    await SosRepository(_client(emptyNote)).raise(note: '');
    final Map<String, dynamic> emptyBody =
        jsonDecode(emptyNote.capturedBody!) as Map<String, dynamic>;
    expect(emptyBody.containsKey('note'), isFalse);
  });

  test('a custom kind overrides the panic default', () async {
    final _CapturingAdapter adapter = _CapturingAdapter(responseJson: _raisedEnvelope());
    await SosRepository(_client(adapter)).raise(kind: 'medical');
    final Map<String, dynamic> body =
        jsonDecode(adapter.capturedBody!) as Map<String, dynamic>;
    expect(body['kind'], 'medical');
  });

  test('a server error surfaces as an ApiException, not a silent success',
      () async {
    final _CapturingAdapter adapter = _CapturingAdapter(
      statusCode: 500,
      responseJson: <String, dynamic>{
        'error': <String, dynamic>{'code': 'server_error', 'message': 'boom'},
      },
    );
    final SosRepository repo = SosRepository(_client(adapter));

    await expectLater(
      repo.raise(),
      throwsA(isA<ApiException>()
          .having((ApiException e) => e.code, 'code', ApiErrorCode.serverError)),
    );
  });

  test('a connection failure surfaces as an offline ApiException', () async {
    final _CapturingAdapter adapter = _CapturingAdapter(
      errorType: DioExceptionType.connectionError,
    );
    final SosRepository repo = SosRepository(_client(adapter));

    await expectLater(
      repo.raise(),
      throwsA(isA<ApiException>().having((ApiException e) => e.isOffline, 'isOffline', isTrue)),
    );
  });
}
