// DoD integration: optimistic send and idempotent reconciliation against the
// live seeded API. Run (API serving on 127.0.0.1:8000):
//   flutter test integration_test/messaging/send_test.dart
//     [--dart-define=CASA_API_BASE=http://10.0.2.2:8000]  (Android emulator)
//
// See docs/qa/REQUESTS.md (F4) for the on-device Q3 deferral note when no
// emulator or desktop target is scaffolded.
import 'package:casapro_app/api/idempotency.dart';
import 'package:casapro_app/features/messaging/models/results.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'live_support.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('a message send is confirmed by the server echo', (WidgetTester tester) async {
    final LiveActor resident = await loginActor(residentOneEmail);

    final String body = 'F4 integration send ${DateTime.now().microsecondsSinceEpoch}';
    final SendResult result = await resident.messaging.send(
      kGeneralChannelId,
      body: body,
      idempotencyKey: newIdempotencyKey(),
    );

    expect(result.message.id, greaterThan(0));
    expect(result.message.body, body);
    expect(result.idempotentReplay, isFalse);
  });

  testWidgets('replaying the same Idempotency-Key reconciles, never duplicates',
      (WidgetTester tester) async {
    final LiveActor resident = await loginActor(residentOneEmail);
    final String key = newIdempotencyKey();
    final String body = 'F4 idempotent ${DateTime.now().microsecondsSinceEpoch}';

    final SendResult first = await resident.messaging.send(
      kGeneralChannelId,
      body: body,
      idempotencyKey: key,
    );
    final SendResult replay = await resident.messaging.send(
      kGeneralChannelId,
      body: body,
      idempotencyKey: key,
    );

    // Same server row on replay (the optimistic pending bubble reconciles to it),
    // and the server flags the replay so no duplicate bubble is created.
    expect(replay.message.id, first.message.id);
    expect(replay.idempotentReplay, isTrue);
  });

  testWidgets('history and after_id delta return the sent message',
      (WidgetTester tester) async {
    final LiveActor resident = await loginActor(residentOneEmail);
    final String body = 'F4 delta ${DateTime.now().microsecondsSinceEpoch}';

    // Establish a baseline newest id, then send and pull the ascending delta.
    final List<int> before =
        (await resident.messaging.history(kGeneralChannelId)).data.map((dynamic m) => m.id as int).toList();
    final int baseline = before.isEmpty ? 0 : before.reduce((int a, int b) => a > b ? a : b);

    final SendResult sent =
        await resident.messaging.send(kGeneralChannelId, body: body, idempotencyKey: newIdempotencyKey());

    final List<int> deltaIds =
        (await resident.messaging.delta(kGeneralChannelId, afterId: baseline)).map((dynamic m) => m.id as int).toList();
    expect(deltaIds, contains(sent.message.id));
  });
}
