// DoD integration: a mention produces the mentioned member's in-app notification
// carrying a working deep link that resolves through the messaging router table.
// The router navigation half (deep link -> ChatScreen) is proven deterministically
// in test/features/messaging/routing_test.dart; here we prove the LIVE half: the
// mention creates the notification and its deep_link parses to the right channel.
//
//   flutter test integration_test/messaging/mention_notify_test.dart
import 'package:casapro_app/api/idempotency.dart';
import 'package:casapro_app/features/messaging/messaging_routes.dart';
import 'package:casapro_app/features/messaging/models/results.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'live_support.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('mentioning a member creates their in-app notification with a routable deep link',
      (WidgetTester tester) async {
    final LiveActor resident1 = await loginActor(residentOneEmail);

    // Resident 1 mentions resident 2 (structured mention, @[6]).
    final String body = 'Please confirm @[$residentTwoUserId] (F4 ${DateTime.now().microsecondsSinceEpoch})';
    final SendResult sent = await resident1.messaging.send(
      kGeneralChannelId,
      body: body,
      idempotencyKey: newIdempotencyKey(),
      mentionUserIds: <int>[residentTwoUserId],
    );
    expect(sent.droppedMentions, isEmpty, reason: 'resident 2 is a co-member, so nothing is dropped');

    // Resident 2 sees an immediate in-app mention notification (quiet-by-default:
    // mentions are always immediate).
    final LiveActor resident2 = await loginActor(residentTwoEmail);
    final List<Map<String, dynamic>> notifications = await fetchNotifications(resident2);

    final Map<String, dynamic> mention = notifications.firstWhere(
      (Map<String, dynamic> n) => (n['category'] ?? '').toString().contains('mention'),
      orElse: () => <String, dynamic>{},
    );
    expect(mention.isNotEmpty, isTrue, reason: 'a mention notification must exist for resident 2');

    // The deep link resolves through the messaging router table to this channel
    // and focuses the exact message.
    final MessagingTarget? target = MessagingDeepLinks.fromRaw(mention['deep_link'] as String?);
    expect(target, isNotNull, reason: 'the notification deep link must resolve to a messaging target');
    expect(target!.channelId, kGeneralChannelId);
    expect(target.focusMessageId, sent.message.id);
    expect(target.location, MessagingRoutes.channel(kGeneralChannelId, focusMessageId: sent.message.id));
  });
}
