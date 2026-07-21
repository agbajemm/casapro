// ApiClient: the single dio-based entry point for every network call.
//
//   - envelope-aware helpers (getObject/getList/post...) parse `data`/`meta`;
//   - failures map to the canonical [ApiException] codes;
//   - the auth interceptor attaches Bearer + X-Estate-Id and refreshes on 401;
//   - `noTenant`/`public` flags steer header behaviour per route;
//   - `idempotent: true` attaches a UUID `Idempotency-Key` (money/access);
//   - TLS validation is never disabled here (SECURITY.md 4); a local-dev
//     cleartext base is allowed only because the base URL is a build config.
import 'package:dio/dio.dart';

import 'api_config.dart';
import 'api_error.dart';
import 'envelope.dart';
import 'idempotency.dart';
import 'interceptors/auth_interceptor.dart';
import 'session_source.dart';

class ApiClient {
  ApiClient({required this.config, required SessionSource Function() session, Dio? dio})
      : _dio = dio ?? Dio() {
    _dio.options
      ..baseUrl = config.apiPrefix
      ..connectTimeout = const Duration(seconds: 15)
      ..receiveTimeout = const Duration(seconds: 30)
      ..headers['Accept'] = 'application/json'
      ..headers['Content-Type'] = 'application/json'
      // Do not throw on 4xx/5xx here; we map them ourselves for a typed result.
      ..validateStatus = (int? status) => status != null && status < 400;
    _dio.interceptors.add(AuthInterceptor(config: config, sessionFactory: session, dio: _dio));
  }

  final ApiConfig config;
  final Dio _dio;

  /// Exposed for the auth layer to reach the raw dio (e.g. streaming SSE later).
  Dio get raw => _dio;

  Options _options({
    bool noTenant = false,
    bool isPublic = false,
    bool idempotent = false,
    Map<String, dynamic>? headers,
  }) {
    return Options(
      headers: <String, dynamic>{
        if (idempotent) 'Idempotency-Key': newIdempotencyKey(),
        ...?headers,
      },
      extra: <String, dynamic>{
        AuthFlags.noTenant: noTenant,
        AuthFlags.public: isPublic,
      },
    );
  }

  Future<ApiResponse<T>> getObject<T>(
    String path,
    T Function(Map<String, dynamic>) fromJson, {
    Map<String, dynamic>? query,
    bool noTenant = false,
    bool isPublic = false,
  }) async {
    return _guard(() async {
      final Response<dynamic> res = await _dio.get<dynamic>(
        path,
        queryParameters: query,
        options: _options(noTenant: noTenant, isPublic: isPublic),
      );
      return parseObject<T>(res.data, fromJson);
    });
  }

  Future<ApiListResponse<T>> getList<T>(
    String path,
    T Function(Map<String, dynamic>) fromJson, {
    Map<String, dynamic>? query,
    bool noTenant = false,
    bool isPublic = false,
  }) async {
    return _guard(() async {
      final Response<dynamic> res = await _dio.get<dynamic>(
        path,
        queryParameters: query,
        options: _options(noTenant: noTenant, isPublic: isPublic),
      );
      return parseList<T>(res.data, fromJson);
    });
  }

  Future<ApiResponse<T>> post<T>(
    String path,
    T Function(Map<String, dynamic>) fromJson, {
    Object? body,
    bool noTenant = false,
    bool isPublic = false,
    bool idempotent = false,
  }) async {
    return _guard(() async {
      final Response<dynamic> res = await _dio.post<dynamic>(
        path,
        data: body,
        options: _options(noTenant: noTenant, isPublic: isPublic, idempotent: idempotent),
      );
      return parseObject<T>(res.data, fromJson);
    });
  }

  Future<ApiResponse<T>> patch<T>(
    String path,
    T Function(Map<String, dynamic>) fromJson, {
    Object? body,
    bool noTenant = false,
  }) async {
    return _guard(() async {
      final Response<dynamic> res = await _dio.patch<dynamic>(
        path,
        data: body,
        options: _options(noTenant: noTenant),
      );
      return parseObject<T>(res.data, fromJson);
    });
  }

  /// DELETE that ignores any body (used for `/me/devices/{id}`, logout).
  Future<void> delete(String path, {Object? body, bool noTenant = false}) async {
    return _guard(() async {
      await _dio.delete<dynamic>(path, data: body, options: _options(noTenant: noTenant));
    });
  }

  /// POST that discards the response body (logout, mark-read).
  Future<void> postVoid(String path, {Object? body, bool noTenant = false}) async {
    return _guard(() async {
      await _dio.post<dynamic>(path, data: body, options: _options(noTenant: noTenant));
    });
  }

  Future<R> _guard<R>(Future<R> Function() run) async {
    try {
      return await run();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
