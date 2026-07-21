// API configuration. The base URL is a build-time config (dart-define) so the
// Android emulator can target 10.0.2.2 while devices and the host use 127.0.0.1.
//
//   flutter run --dart-define=CASA_API_BASE=http://10.0.2.2:8000
//
// Defaults to the local host base. Only first-party hosts (derived from the
// base) ever receive the bearer token (SECURITY.md 5).
import 'package:flutter/foundation.dart';

@immutable
class ApiConfig {
  const ApiConfig({required this.baseUrl});

  /// The origin, e.g. http://127.0.0.1:8000 (no trailing slash, no /api/v1).
  final String baseUrl;

  /// The versioned API prefix used by every tenant/me/auth route.
  String get apiPrefix => '$baseUrl/api/v1';

  /// The set of hosts considered first-party. A token is never attached to any
  /// other host (public verify pages, external links, uploads to signed URLs).
  Set<String> get firstPartyHosts => <String>{Uri.parse(baseUrl).host};

  /// True when [host] may receive the Authorization header.
  bool isFirstParty(String host) => firstPartyHosts.contains(host);

  /// Reads the compile-time base. Falls back to the local host origin.
  static ApiConfig fromEnvironment() {
    const String base = String.fromEnvironment(
      'CASA_API_BASE',
      defaultValue: 'http://127.0.0.1:8000',
    );
    return const ApiConfig(baseUrl: base);
  }
}
