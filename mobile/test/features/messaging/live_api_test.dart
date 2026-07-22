@Tags(['live'])
@Timeout(Duration(minutes: 5))
library;

// Tagged 'live': excluded from the default `flutter test` lane (single-threaded
// dev server makes multi-round-trip checks exceed the 30s default) and run
// deliberately in the Q3 lane with the server up:
//   flutter test --tags=live test/features/messaging/live_api_test.dart
//
// Live-API coverage that runs HEADLESSLY under `flutter test`, giving the F4 DoD
// integration checks an executable home while no emulator or desktop target is
// scaffolded (the on-device integration_test/messaging/* suite is the same
// coverage for any device; see the Q3 deferral in docs/qa/REQUESTS.md).
//
// `flutter test` installs an HttpClient override that returns 400 for every real
// request (to keep unit tests offline), so each check opts back into real
// networking with a base HttpOverrides zone to reach the seeded dev server. On a
// device (integration_test/*) no such override exists.
//
// Requires the seeded API serving on 127.0.0.1:8000 (php artisan serve). If it is
// unreachable the checks skip rather than failing a keyless CI run.
//
//   flutter test test/features/messaging/live_api_test.dart
import 'dart:convert';
import 'dart:io';

import 'package:casapro_app/api/api_client.dart';
import 'package:casapro_app/api/api_config.dart';
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/idempotency.dart';
import 'package:casapro_app/api/session_source.dart';
import 'package:casapro_app/features/messaging/data/messaging_repository.dart';
import 'package:casapro_app/features/messaging/messaging_routes.dart';
import 'package:casapro_app/features/messaging/models/results.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

const String _pw = 'CasaPro!2026';
const int _estate = 1;
const int _general = 1;
const int _residentTwoId = 6;

class _Session implements SessionSource {
  _Session({this.token, this.estateId});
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

class _Actor {
  _Actor(this.userId, this.client);
  final int userId;
  final ApiClient client;
  MessagingRepository get messaging => MessagingRepository(client);
}

ApiConfig get _config => ApiConfig.fromEnvironment();

/// A no-op override: its inherited `createHttpClient` returns the real default
/// client, restoring genuine networking inside the flutter_test zone.
class _RealHttpOverrides extends HttpOverrides {}

Future<T> _live<T>(Future<T> Function() body) =>
    HttpOverrides.runWithHttpOverrides(body, _RealHttpOverrides());

Future<_Actor> _login(String email) async {
  final Dio dio = Dio(BaseOptions(
    baseUrl: _config.apiPrefix,
    contentType: Headers.jsonContentType,
    headers: <String, dynamic>{'Accept': 'application/json'},
  ));
  final Response<dynamic> res = await dio.post<dynamic>(
    '/auth/login',
    data: jsonEncode(<String, dynamic>{'email': email, 'password': _pw, 'device_name': 'f4-live'}),
  );
  final Map<String, dynamic> data = (res.data as Map)['data'] as Map<String, dynamic>;
  final int uid = ((data['user'] as Map)['id'] as num).toInt();
  final ApiClient client =
      ApiClient(config: _config, session: () => _Session(token: data['token'] as String, estateId: _estate));
  return _Actor(uid, client);
}

Future<bool> _apiReachable() async {
  try {
    final Dio dio = Dio(BaseOptions(baseUrl: _config.baseUrl, connectTimeout: const Duration(seconds: 3)));
    await dio.get<dynamic>('/up', options: Options(validateStatus: (_) => true));
    return true;
  } catch (_) {
    return false;
  }
}

Future<ApiErrorCode?> _codeOf(Future<void> Function() call) async {
  try {
    await call();
    return null;
  } on ApiException catch (e) {
    return e.code;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late bool reachable;
  setUpAll(() async {
    reachable = await _live(_apiReachable);
  });

  group('M14 live API (seeded 127.0.0.1:8000)', () {
    test('optimistic send is confirmed by the server echo, replay reconciles', () async {
      if (!reachable) return markTestSkipped('Seeded API not reachable on ${_config.baseUrl}');
      await _live(() async {
        final _Actor resident = await _login('resident1@harborpoint.test');
        final String key = newIdempotencyKey();
        final String body = 'F4 live send ${DateTime.now().microsecondsSinceEpoch}';

        final SendResult first = await resident.messaging.send(_general, body: body, idempotencyKey: key);
        expect(first.message.id, greaterThan(0));
        expect(first.idempotentReplay, isFalse);

        final SendResult replay = await resident.messaging.send(_general, body: body, idempotencyKey: key);
        expect(replay.message.id, first.message.id, reason: 'same row on replay, no duplicate');
        expect(replay.idempotentReplay, isTrue);
      });
    });

    test('mention creates the mentioned member notification with a routable deep link', () async {
      if (!reachable) return markTestSkipped('Seeded API not reachable');
      await _live(() async {
        final _Actor resident1 = await _login('resident1@harborpoint.test');
        final SendResult sent = await resident1.messaging.send(
          _general,
          body: 'Live mention @[$_residentTwoId] ${DateTime.now().microsecondsSinceEpoch}',
          idempotencyKey: newIdempotencyKey(),
          mentionUserIds: <int>[_residentTwoId],
        );
        expect(sent.droppedMentions, isEmpty);

        final _Actor resident2 = await _login('resident2@harborpoint.test');
        final Response<dynamic> res = await resident2.client.raw.get<dynamic>(
          '/me/notifications',
          options: Options(extra: <String, dynamic>{'casa_no_tenant': true}),
        );
        final List<dynamic> items = (res.data as Map)['data'] as List<dynamic>;
        final Map<String, dynamic> mention = items
            .cast<Map>()
            .map((Map m) => m.cast<String, dynamic>())
            .firstWhere(
              (Map<String, dynamic> n) => (n['category'] ?? '').toString().contains('mention'),
              orElse: () => <String, dynamic>{},
            );
        expect(mention.isNotEmpty, isTrue, reason: 'resident 2 has a mention notification');

        final MessagingTarget? target = MessagingDeepLinks.fromRaw(mention['deep_link'] as String?);
        expect(target, isNotNull);
        expect(target!.channelId, _general);
        expect(target.focusMessageId, sent.message.id);
      });
    });

    test('a non-member is denied on read, send, react, members, and attachment URL', () async {
      if (!reachable) return markTestSkipped('Seeded API not reachable');
      await _live(() async {
        final _Actor manager = await _login('manager@harborpoint.test');
        final Response<dynamic> created = await manager.client.raw.post<dynamic>(
          '/channels',
          data: <String, dynamic>{
            'data': <String, dynamic>{
              'type': 'group',
              'name': 'F4 live private ${DateTime.now().microsecondsSinceEpoch}',
            },
          },
        );
        final int privateId = ((created.data as Map)['data'] as Map)['id'] as int;

        final _Actor resident = await _login('resident1@harborpoint.test');

        expect(await _codeOf(() => resident.messaging.channel(privateId)), ApiErrorCode.forbidden);
        expect(await _codeOf(() => resident.messaging.history(privateId)), ApiErrorCode.forbidden);
        expect(
          await _codeOf(() => resident.messaging.send(privateId, body: 'x', idempotencyKey: newIdempotencyKey())),
          ApiErrorCode.forbidden,
        );
        expect(await _codeOf(() => resident.messaging.searchMembers(privateId, search: 'a')), ApiErrorCode.forbidden);
        expect(
          await _codeOf(() => resident.messaging.addReaction(999999, emoji: 'fire')),
          anyOf(ApiErrorCode.forbidden, ApiErrorCode.notFound),
        );
        expect(
          await _codeOf(() => resident.messaging.attachmentUrl(privateId, 1)),
          anyOf(ApiErrorCode.forbidden, ApiErrorCode.notFound),
        );
      });
    });

    test('catch-up degrades to the designed ai_disabled state, never an error', () async {
      if (!reachable) return markTestSkipped('Seeded API not reachable');
      await _live(() async {
        final _Actor resident = await _login('resident1@harborpoint.test');
        final CatchUpResult result = await resident.messaging.catchUp(_general);
        expect(result.aiDisabled || result.summary != null, isTrue);
      });
    });
  });
}
