import 'package:casapro_app/features/messaging/models/message.dart';
import 'package:casapro_app/features/messaging/models/reactions.dart';
import 'package:casapro_app/features/messaging/ui/widgets/message_bubble.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../helpers.dart';

Message _msg({
  int id = 1,
  int senderId = 44,
  String name = 'Ada O.',
  String body = 'Water is back on our line',
  MessageKind kind = MessageKind.user,
  bool deleted = false,
  ReplyRef? replyTo,
  List<MessageReaction> reactions = const <MessageReaction>[],
  DateTime? editedAt,
  MessageSendState sendState = MessageSendState.sent,
  List<Mention> mentions = const <Mention>[],
}) {
  return Message(
    id: id,
    sender: MessageSender(userId: senderId, name: name, unit: 'B4-12'),
    body: body,
    kind: kind,
    deleted: deleted,
    replyTo: replyTo,
    reactions: reactions,
    editedAt: editedAt,
    mentions: mentions,
    sendState: sendState,
    createdAt: DateTime.utc(2026, 7, 20, 14, 2),
  );
}

Widget _bubble(Message m, {bool isMine = false}) => MessageBubble(
      message: m,
      isMine: isMine,
      reduceMotion: true,
      nameResolver: (int id) => id == 6 ? 'Femi Adeyemi' : 'member',
    );

void main() {
  group('MessageBubble variants', () {
    testWidgets('received bubble shows sender and body', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg())));
      expect(find.textContaining('Ada O.'), findsOneWidget);
      expect(find.text('Water is back on our line'), findsOneWidget);
    });

    testWidgets('sent bubble hides the sender name (it is mine)', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(name: 'Me'), isMine: true)));
      expect(find.textContaining('Me'), findsNothing);
      expect(find.text('Water is back on our line'), findsOneWidget);
    });

    testWidgets('system message renders centered, not as a bubble body', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(kind: MessageKind.system, body: 'Ada joined'))));
      expect(find.text('Ada joined'), findsOneWidget);
    });

    testWidgets('deleted message renders the tombstone copy', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(deleted: true))));
      expect(find.text('message deleted'), findsOneWidget);
    });

    testWidgets('edited message shows the edited marker', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(editedAt: DateTime.utc(2026, 7, 20, 14, 5)))));
      expect(find.text('edited'), findsOneWidget);
    });

    testWidgets('reply renders the quoted snippet and author', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(
        replyTo: const ReplyRef(id: 2, snippet: 'Is the gym open?', author: 'Chidinma Eze'),
      ))));
      expect(find.text('Chidinma Eze'), findsOneWidget);
      expect(find.text('Is the gym open?'), findsOneWidget);
    });

    testWidgets('pending bubble shows the clock (optimistic) indicator', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(
        _msg(sendState: MessageSendState.pending),
        isMine: true,
      )));
      expect(find.byIcon(Icons.schedule), findsOneWidget);
    });

    testWidgets('failed bubble offers a retry affordance', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(
        _msg(sendState: MessageSendState.failed),
        isMine: true,
      )));
      expect(find.textContaining('Tap to retry'), findsOneWidget);
    });

    testWidgets('reactions render with their count', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(
        reactions: const <MessageReaction>[MessageReaction(emoji: 'fire', count: 3, me: true)],
      ))));
      expect(find.text('3'), findsOneWidget);
    });

    testWidgets('a mention is rendered against the resolver, not the raw @[id]',
        (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(_bubble(_msg(
        body: 'Please confirm @[6]',
        mentions: const <Mention>[Mention(userId: 6)],
      ))));
      expect(find.textContaining('@Femi Adeyemi'), findsOneWidget);
      expect(find.textContaining('@[6]'), findsNothing);
    });
  });
}
