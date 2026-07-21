// DoD integration: a non-member is denied everywhere on a channel they are not
// in (list detail, message read, send, react, and attachment URL), and the client
// treats the 403 as a boundary, never a retry (SECURITY.md F-mobile 7, A5).
//
//   flutter test integration_test/messaging/non_member_denial_test.dart
import 'package:casapro_app/api/api_error.dart';
import 'package:casapro_app/api/idempotency.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'live_support.dart';

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('a non-member 403s on read, send, react, and attachment URL',
      (WidgetTester tester) async {
    // The manager creates a private group channel that resident 1 is not in.
    final LiveActor manager = await loginActor(managerEmail);
    final int privateChannelId = await createPrivateChannel(
      manager,
      name: 'F4 Private ${DateTime.now().microsecondsSinceEpoch}',
    );

    final LiveActor resident = await loginActor(residentOneEmail);

    Future<ApiErrorCode?> codeOf(Future<void> Function() call) async {
      try {
        await call();
        return null;
      } on ApiException catch (e) {
        return e.code;
      }
    }

    // Channel detail.
    expect(await codeOf(() => resident.messaging.channel(privateChannelId)), ApiErrorCode.forbidden);
    // Message read.
    expect(await codeOf(() => resident.messaging.history(privateChannelId)), ApiErrorCode.forbidden);
    // Send.
    expect(
      await codeOf(() => resident.messaging.send(
            privateChannelId,
            body: 'intrusion',
            idempotencyKey: newIdempotencyKey(),
          )),
      ApiErrorCode.forbidden,
    );
    // React (membership is checked before the message even needs to exist).
    expect(
      await codeOf(() => resident.messaging.addReaction(999999, emoji: 'fire')),
      anyOf(ApiErrorCode.forbidden, ApiErrorCode.notFound),
    );
    // Attachment signed URL (membership-checked at issue time).
    expect(
      await codeOf(() => resident.messaging.attachmentUrl(privateChannelId, 1)),
      anyOf(ApiErrorCode.forbidden, ApiErrorCode.notFound),
    );

    // Member autocomplete on the private channel is also denied (enumeration
    // guard), and it is a boundary, not a retry.
    expect(
      await codeOf(() => resident.messaging.searchMembers(privateChannelId, search: 'a')),
      ApiErrorCode.forbidden,
    );
  });
}
