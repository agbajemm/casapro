// Canonical API error codes and their client mapping (CONVENTIONS.md Envelope).
// Every failed call surfaces as an [ApiException] carrying one [ApiErrorCode],
// so screens branch on a typed enum, never on a magic string or raw status.
import 'package:dio/dio.dart';

/// The canonical error codes from CONVENTIONS.md. `unknown` covers a transport
/// failure or an unrecognised body; `offline` marks a no-connectivity failure.
enum ApiErrorCode {
  validationFailed, // 422 validation_failed
  unauthenticated, // 401 unauthenticated
  forbidden, // 403 forbidden
  notFound, // 404 not_found
  conflict, // 409 conflict
  throttled, // 429 throttled
  idempotencyReplay, // 409 idempotency_replay
  paymentFailed, // 402 payment_failed
  serverError, // 500 server_error
  offline, // no connectivity (client-side)
  unknown; // transport / unparseable

  static ApiErrorCode fromWire(String? code) {
    switch (code) {
      case 'validation_failed':
        return ApiErrorCode.validationFailed;
      case 'unauthenticated':
        return ApiErrorCode.unauthenticated;
      case 'forbidden':
        return ApiErrorCode.forbidden;
      case 'not_found':
        return ApiErrorCode.notFound;
      case 'conflict':
        return ApiErrorCode.conflict;
      case 'throttled':
        return ApiErrorCode.throttled;
      case 'idempotency_replay':
        return ApiErrorCode.idempotencyReplay;
      case 'payment_failed':
        return ApiErrorCode.paymentFailed;
      case 'server_error':
        return ApiErrorCode.serverError;
      default:
        return ApiErrorCode.unknown;
    }
  }

  /// Maps an HTTP status to a code when the body carries no `error.code`.
  static ApiErrorCode fromStatus(int? status) {
    switch (status) {
      case 401:
        return ApiErrorCode.unauthenticated;
      case 402:
        return ApiErrorCode.paymentFailed;
      case 403:
        return ApiErrorCode.forbidden;
      case 404:
        return ApiErrorCode.notFound;
      case 409:
        return ApiErrorCode.conflict;
      case 422:
        return ApiErrorCode.validationFailed;
      case 429:
        return ApiErrorCode.throttled;
      case 500:
        return ApiErrorCode.serverError;
      default:
        return ApiErrorCode.unknown;
    }
  }
}

/// A typed failure carrying the canonical code, a human message, per-field
/// validation errors, the HTTP status, and any step-up hint the server sent.
class ApiException implements Exception {
  const ApiException({
    required this.code,
    required this.message,
    this.fields = const <String, String>{},
    this.statusCode,
    this.stepUpRequired = false,
  });

  final ApiErrorCode code;
  final String message;
  final Map<String, String> fields;
  final int? statusCode;

  /// True when the server returned `fields.step_up: "required"` (a surface that
  /// F2/F3 must arm a step-up window for before retrying).
  final bool stepUpRequired;

  bool get isUnauthenticated => code == ApiErrorCode.unauthenticated;
  bool get isForbidden => code == ApiErrorCode.forbidden;
  bool get isOffline => code == ApiErrorCode.offline;

  /// Builds an [ApiException] from a Dio failure, parsing the error envelope.
  factory ApiException.fromDio(DioException e) {
    // Connectivity failures never reached the server.
    switch (e.type) {
      case DioExceptionType.connectionError:
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.receiveTimeout:
      case DioExceptionType.sendTimeout:
        return const ApiException(
          code: ApiErrorCode.offline,
          message: 'You appear to be offline. Check your connection and try again.',
        );
      case DioExceptionType.badResponse:
      case DioExceptionType.cancel:
      case DioExceptionType.badCertificate:
      case DioExceptionType.transformTimeout:
      case DioExceptionType.unknown:
        break;
    }

    final int? status = e.response?.statusCode;
    final Object? data = e.response?.data;

    String? wireCode;
    String message = 'Something went wrong. Please try again.';
    final Map<String, String> fields = <String, String>{};
    bool stepUp = false;

    if (data is Map) {
      final Object? error = data['error'];
      if (error is Map) {
        // Canonical envelope: { error: { code, message, fields } }.
        wireCode = error['code'] as String?;
        if (error['message'] is String) message = error['message'] as String;
        final Object? f = error['fields'];
        if (f is Map) {
          f.forEach((Object? k, Object? v) {
            fields['$k'] = v is List ? v.join(' ') : '$v';
          });
          if (fields['step_up'] == 'required') stepUp = true;
        }
      } else if (data['errors'] is Map || data['message'] is String) {
        // Resilience to the Laravel default validation shape
        // ({ message, errors: { field: [msg] } }); the API currently emits this
        // for 422 instead of the canonical envelope (see docs/qa/REQUESTS.md).
        if (data['message'] is String) message = data['message'] as String;
        final Object? errs = data['errors'];
        if (errs is Map) {
          errs.forEach((Object? k, Object? v) {
            fields['$k'] = v is List ? v.join(' ') : '$v';
          });
          if (fields['step_up'] == 'required') stepUp = true;
        }
      }
    }

    final ApiErrorCode code =
        wireCode != null ? ApiErrorCode.fromWire(wireCode) : ApiErrorCode.fromStatus(status);
    return ApiException(
      code: code,
      message: message,
      fields: fields,
      statusCode: status,
      stepUpRequired: stepUp,
    );
  }

  @override
  String toString() => 'ApiException($code, status=$statusCode): $message';
}
