// AuthInterceptor: attaches `Authorization: Bearer` and `X-Estate-Id`, refreshes
// on 401 by re-arming the session, and NEVER sends a token to a non-first-party
// host (SECURITY.md 5). `X-Estate-Id` is suppressed on NO-TENANT routes.
import 'package:dio/dio.dart';

import '../api_config.dart';
import '../session_source.dart';

/// Request extra flags the client sets to steer this interceptor.
abstract final class AuthFlags {
  const AuthFlags._();

  /// Marks a NO-TENANT route (`/auth/*`, `/me/*`): no `X-Estate-Id` is sent.
  static const String noTenant = 'casa_no_tenant';

  /// Marks a PUBLIC route (badge verify, external): no bearer token is sent.
  static const String public = 'casa_public';

  /// Internal: set once a request has already been retried after a re-arm, so
  /// a second 401 does not loop.
  static const String retried = 'casa_retried';
}

class AuthInterceptor extends QueuedInterceptor {
  AuthInterceptor({required this.config, required this.sessionFactory, required this.dio});

  final ApiConfig config;
  final SessionSource Function() sessionFactory;
  final Dio dio;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final SessionSource session = sessionFactory();
    final bool isPublic = options.extra[AuthFlags.public] == true;
    final bool isNoTenant = options.extra[AuthFlags.noTenant] == true;
    final bool firstParty = config.isFirstParty(options.uri.host);

    // Bearer only on first-party, non-public routes.
    if (!isPublic && firstParty && session.token != null) {
      options.headers['Authorization'] = 'Bearer ${session.token}';
    } else {
      options.headers.remove('Authorization');
    }

    // X-Estate-Id only on tenant-scoped first-party routes.
    if (!isNoTenant && !isPublic && firstParty && session.estateId != null) {
      options.headers['X-Estate-Id'] = '${session.estateId}';
    } else {
      options.headers.remove('X-Estate-Id');
    }

    handler.next(options);
  }

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final RequestOptions req = err.requestOptions;
    final bool is401 = err.response?.statusCode == 401;
    final bool alreadyRetried = req.extra[AuthFlags.retried] == true;
    final bool isPublic = req.extra[AuthFlags.public] == true;
    final SessionSource session = sessionFactory();

    if (is401 && !alreadyRetried && !isPublic) {
      final bool rearmed = await session.reArm();
      if (rearmed) {
        req.extra[AuthFlags.retried] = true;
        // Re-attach the fresh token and replay once.
        if (session.token != null) {
          req.headers['Authorization'] = 'Bearer ${session.token}';
        }
        try {
          final Response<dynamic> response = await dio.fetch<dynamic>(req);
          return handler.resolve(response);
        } on DioException catch (retryError) {
          return handler.next(retryError);
        }
      }
      // Could not recover: wipe and route to login.
      await session.onUnauthenticated();
    }

    handler.next(err);
  }
}
