import 'package:casapro_app/features/messaging/models/channel.dart';
import 'package:casapro_app/features/messaging/ui/widgets/composer.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../helpers.dart';

const ChannelMember _femi = ChannelMember(userId: 6, name: 'Femi Adeyemi', unit: '12A');

Future<List<ChannelMember>> _search(String query) async {
  if ('femi adeyemi'.contains(query.toLowerCase())) return <ChannelMember>[_femi];
  return <ChannelMember>[];
}

void main() {
  group('Composer mention popover', () {
    testWidgets('typing @query shows the co-member popover and inserts a mention',
        (WidgetTester tester) async {
      String? sentBody;
      List<int>? sentIds;
      await tester.pumpWidget(wrapForTest(Composer(
        amChannelAdmin: false,
        searchMembers: _search,
        onSend: ({required String body, required List<int> mentionIds, required bool everyone}) {
          sentBody = body;
          sentIds = mentionIds;
        },
      )));

      await tester.enterText(find.byType(TextField), 'Hi @fe');
      await tester.pump(const Duration(milliseconds: 250));
      await tester.pump();

      expect(find.text('Femi Adeyemi'), findsOneWidget);

      await tester.tap(find.text('Femi Adeyemi'));
      await tester.pump();

      // Send and assert the structured body carries @[6], not the display name.
      await tester.tap(find.byIcon(Icons.send_rounded));
      await tester.pump();

      expect(sentBody, 'Hi @[6]');
      expect(sentIds, <int>[6]);
    });

    testWidgets('@everyone is hidden for a non-admin in the composer', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(Composer(
        amChannelAdmin: false,
        searchMembers: (String q) async => <ChannelMember>[],
        onSend: ({required String body, required List<int> mentionIds, required bool everyone}) {},
      )));

      await tester.enterText(find.byType(TextField), 'Hey @ev');
      await tester.pump(const Duration(milliseconds: 250));
      await tester.pump();

      expect(find.text('@everyone'), findsNothing);
    });

    testWidgets('@everyone is offered to a channel admin', (WidgetTester tester) async {
      bool? sentEveryone;
      await tester.pumpWidget(wrapForTest(Composer(
        amChannelAdmin: true,
        searchMembers: (String q) async => <ChannelMember>[],
        onSend: ({required String body, required List<int> mentionIds, required bool everyone}) {
          sentEveryone = everyone;
        },
      )));

      await tester.enterText(find.byType(TextField), 'Notice @ev');
      await tester.pump(const Duration(milliseconds: 250));
      await tester.pump();

      expect(find.text('@everyone'), findsOneWidget);

      await tester.tap(find.text('@everyone'));
      await tester.pump();
      await tester.tap(find.byIcon(Icons.send_rounded));
      await tester.pump();

      expect(sentEveryone, isTrue);
    });

    testWidgets('empty input does not fire onSend', (WidgetTester tester) async {
      bool sent = false;
      await tester.pumpWidget(wrapForTest(Composer(
        amChannelAdmin: false,
        searchMembers: _search,
        onSend: ({required String body, required List<int> mentionIds, required bool everyone}) {
          sent = true;
        },
      )));
      await tester.tap(find.byIcon(Icons.send_rounded));
      await tester.pump();
      expect(sent, isFalse);
    });
  });
}
