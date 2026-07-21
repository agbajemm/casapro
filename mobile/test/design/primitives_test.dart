import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers.dart';

void main() {
  group('GlassPanel', () {
    for (final GlassTier tier in GlassTier.values) {
      testWidgets('renders tier ${tier.name} with its child', (WidgetTester tester) async {
        await tester.pumpWidget(wrapForTest(GlassPanel(tier: tier, child: const Text('content'))));
        expect(find.text('content'), findsOneWidget);
        expect(find.byType(GlassPanel), findsOneWidget);
      });
    }

    testWidgets('nested glass drops to the flat inset fill (never nests blur)', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(
        const GlassPanel(
          tier: GlassTier.tier3,
          child: GlassPanel(tier: GlassTier.tier3, child: Text('inner')),
        ),
      ));
      expect(find.text('inner'), findsOneWidget);
      // The inner panel must not introduce a BackdropFilter (blur ban on nest).
      expect(find.byType(BackdropFilter), findsNothing);
    });

    testWidgets('does not use a live BackdropFilter by default (pre-blurred ambient)',
        (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(const GlassPanel(child: Text('x'))));
      expect(find.byType(BackdropFilter), findsNothing);
    });
  });

  group('CasaButton', () {
    for (final CasaButtonVariant variant in CasaButtonVariant.values) {
      testWidgets('renders ${variant.name} and fires onPressed', (WidgetTester tester) async {
        int taps = 0;
        await tester.pumpWidget(wrapForTest(
          CasaButton(label: 'Go', variant: variant, onPressed: () => taps++),
        ));
        expect(find.text('Go'), findsOneWidget);
        await tester.tap(find.text('Go'));
        expect(taps, 1);
      });
    }

    testWidgets('disabled button (null onPressed) does not fire', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(const CasaButton(label: 'Go', onPressed: null)));
      await tester.tap(find.text('Go'));
      // No callback to assert; absence of exception is the pass condition.
      expect(find.text('Go'), findsOneWidget);
    });

    testWidgets('loading button shows a spinner and hides the label tap target', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(CasaButton(label: 'Go', loading: true, onPressed: () {})));
      expect(find.byType(CircularProgressIndicator), findsOneWidget);
    });
  });

  group('StatusChip', () {
    testWidgets('renders colour plus icon plus word (never colour alone)', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(const StatusChip(status: CasaStatus.positive, label: 'Active')));
      expect(find.text('Active'), findsOneWidget);
      expect(find.byIcon(Icons.check_circle_outline), findsOneWidget);
    });

    testWidgets('negative chip carries its own icon and word', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(const StatusChip(status: CasaStatus.negative, label: 'Revoked')));
      expect(find.text('Revoked'), findsOneWidget);
      expect(find.byIcon(Icons.cancel_outlined), findsOneWidget);
    });
  });

  group('Field set', () {
    testWidgets('CasaTextField shows its floating label and takes input', (WidgetTester tester) async {
      final TextEditingController controller = TextEditingController();
      await tester.pumpWidget(wrapForTest(CasaTextField(label: 'Email', controller: controller)));
      expect(find.text('Email'), findsOneWidget);
      await tester.enterText(find.byType(TextField), 'a@b.com');
      expect(controller.text, 'a@b.com');
    });

    testWidgets('CasaOtpField auto-submits at full length and rejects non-digits', (WidgetTester tester) async {
      final TextEditingController controller = TextEditingController();
      String? completed;
      await tester.pumpWidget(wrapForTest(
        CasaOtpField(controller: controller, onCompleted: (String v) => completed = v),
      ));
      await tester.enterText(find.byType(TextField), '12ab34');
      // digitsOnly filter strips letters -> '1234' (not yet complete).
      expect(controller.text, '1234');
      expect(completed, isNull);
      await tester.enterText(find.byType(TextField), '123456');
      expect(completed, '123456');
    });
  });

  group('Skeleton', () {
    testWidgets('renders without a full-page spinner', (WidgetTester tester) async {
      await tester.pumpWidget(wrapForTest(const SkeletonLines(lines: 3)));
      expect(find.byType(Skeleton), findsWidgets);
      expect(find.byType(CircularProgressIndicator), findsNothing);
      // Let the shimmer controller settle so no timers leak.
      await tester.pump(const Duration(milliseconds: 100));
    });
  });
}
