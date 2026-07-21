// Shared helpers for the M14 live integration tests. These run against the local
// seeded API (php artisan serve on 127.0.0.1:8000; Android emulator: pass
// --dart-define=CASA_API_BASE=http://10.0.2.2:8000). Seeded actors and the shared
// password come from docs/SEED_LOGINS.md.
//
// The tests build the real ApiClient over a fixed session (token + estate id)
// so they exercise the exact headers, envelope parsing, and error mapping the
// app uses, then drive the real MessagingRepository.
import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/features/messaging/data/messaging_repository.dart';
import 'package:dio/dio.dart';

const String kSeedPassword = 'CasaPro!2026';
const int kHarborPointEstateId = 1;
const int kGeneralChannelId = 1;

/// Seeded actors (docs/SEED_LOGINS.md).
const String residentOneEmail = 'resident1@harborpoint.test'; // Chidinma Eze (id 5)
const String residentTwoEmail = 'resident2@harborpoint.test'; // Femi Adeyemi (id 6)
const String managerEmail = 'manager@harborpoint.test'; // Tunde Bakare (id 3)
const int residentTwoUserId = 6;

/// A minimal fixed session for the API client during a test.
class FixedSession implements SessionSource {
  FixedSession({this.token, this.estateId});

  @override
  String? token;
  @override
  int? estateId;

  @override
  Set<String> get abilities => const <String>{};
  @override
  Future<bool> reArm() async => false;
  @override
  Future<void> onUnauthenticated() async {}
}

class LiveActor {
  LiveActor({required this.token, required this.userId, required this.client});

  final String token;
  final int userId;
  final ApiClient client;

  MessagingRepository get messaging => MessagingRepository(client);
}

ApiConfig get liveConfig => ApiConfig.fromEnvironment();

/// Logs in a seeded actor and returns an authenticated [LiveActor] bound to the
/// harbor-point estate.
Future<LiveActor> loginActor(String email, {int estateId = kHarborPointEstateId}) async {
  final Dio dio = Dio(BaseOptions(
    baseUrl: liveConfig.apiPrefix,
    headers: <String, dynamic>{'Accept': 'application/json'},
  ));
  final Response<dynamic> res = await dio.post<dynamic>(
    '/auth/login',
    data: <String, dynamic>{'email': email, 'password': kSeedPassword, 'device_name': 'f4-integration'},
  );
  final Map<String, dynamic> data = (res.data as Map)['data'] as Map<String, dynamic>;
  final String token = data['token'] as String;
  final int userId = ((data['user'] as Map)['id'] as num).toInt();
  final FixedSession session = FixedSession(token: token, estateId: estateId);
  final ApiClient client = ApiClient(config: liveConfig, session: () => session);
  return LiveActor(token: token, userId: userId, client: client);
}

/// Reads a caller's in-app notifications (NO-TENANT), newest first.
Future<List<Map<String, dynamic>>> fetchNotifications(LiveActor actor) async {
  final Response<dynamic> res = await actor.client.raw.get<dynamic>(
    '/me/notifications',
    options: Options(extra: <String, dynamic>{'casa_no_tenant': true}),
  );
  final Object? data = (res.data as Map)['data'];
  return <Map<String, dynamic>>[
    if (data is List)
      for (final Object? n in data) (n as Map).cast<String, dynamic>(),
  ];
}

/// Creates a private group channel owned only by the manager (no [excluded]
/// resident), so a non-member denial can be proven. Returns the new channel id.
Future<int> createPrivateChannel(LiveActor manager, {required String name}) async {
  final Response<dynamic> res = await manager.client.raw.post<dynamic>(
    '/channels',
    data: <String, dynamic>{
      'data': <String, dynamic>{'type': 'group', 'name': name},
    },
  );
  return ((res.data as Map)['data'] as Map)['id'] as int;
}
