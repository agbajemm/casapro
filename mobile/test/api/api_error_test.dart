import 'package:casapro_app/api/api_error.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

DioException _badResponse(int status, Object? body) {
  final RequestOptions req = RequestOptions(path: '/x');
  return DioException(
    requestOptions: req,
    type: DioExceptionType.badResponse,
    response: Response<dynamic>(requestOptions: req, statusCode: status, data: body),
  );
}

void main() {
  group('ApiErrorCode.fromWire', () {
    test('maps every canonical code', () {
      expect(ApiErrorCode.fromWire('validation_failed'), ApiErrorCode.validationFailed);
      expect(ApiErrorCode.fromWire('unauthenticated'), ApiErrorCode.unauthenticated);
      expect(ApiErrorCode.fromWire('forbidden'), ApiErrorCode.forbidden);
      expect(ApiErrorCode.fromWire('not_found'), ApiErrorCode.notFound);
      expect(ApiErrorCode.fromWire('conflict'), ApiErrorCode.conflict);
      expect(ApiErrorCode.fromWire('throttled'), ApiErrorCode.throttled);
      expect(ApiErrorCode.fromWire('idempotency_replay'), ApiErrorCode.idempotencyReplay);
      expect(ApiErrorCode.fromWire('payment_failed'), ApiErrorCode.paymentFailed);
      expect(ApiErrorCode.fromWire('server_error'), ApiErrorCode.serverError);
      expect(ApiErrorCode.fromWire('who_knows'), ApiErrorCode.unknown);
    });
  });

  group('ApiException.fromDio', () {
    test('parses the error envelope, fields and step-up hint', () {
      final ApiException e = ApiException.fromDio(_badResponse(403, <String, dynamic>{
        'error': <String, dynamic>{
          'code': 'forbidden',
          'message': 'Step up first.',
          'fields': <String, dynamic>{'step_up': 'required'},
        },
      }));
      expect(e.code, ApiErrorCode.forbidden);
      expect(e.message, 'Step up first.');
      expect(e.stepUpRequired, isTrue);
      expect(e.statusCode, 403);
    });

    test('falls back to status mapping when no error.code is present', () {
      final ApiException e = ApiException.fromDio(_badResponse(422, <String, dynamic>{}));
      expect(e.code, ApiErrorCode.validationFailed);
    });

    test('connection errors surface as offline, not unknown', () {
      final ApiException e = ApiException.fromDio(DioException(
        requestOptions: RequestOptions(path: '/x'),
        type: DioExceptionType.connectionError,
      ));
      expect(e.code, ApiErrorCode.offline);
      expect(e.isOffline, isTrue);
    });

    test('parses the Laravel default validation shape (contract drift resilience)', () {
      final ApiException e = ApiException.fromDio(_badResponse(422, <String, dynamic>{
        'message': 'The fcm token field is required.',
        'errors': <String, dynamic>{
          'fcm_token': <String>['The fcm token field is required.'],
        },
      }));
      expect(e.code, ApiErrorCode.validationFailed);
      expect(e.message, 'The fcm token field is required.');
      expect(e.fields['fcm_token'], 'The fcm token field is required.');
    });

    test('validation fields are flattened to strings', () {
      final ApiException e = ApiException.fromDio(_badResponse(422, <String, dynamic>{
        'error': <String, dynamic>{
          'code': 'validation_failed',
          'message': 'Invalid.',
          'fields': <String, dynamic>{
            'email': <String>['The email is invalid.'],
          },
        },
      }));
      expect(e.fields['email'], 'The email is invalid.');
    });
  });
}
