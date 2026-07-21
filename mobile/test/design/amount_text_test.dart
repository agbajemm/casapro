import 'package:casapro_app/design/design.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers.dart';

void main() {
  group('formatKobo', () {
    test('formats whole naira with the naira symbol and thousands separators', () {
      expect(formatKobo(150000000), '₦1,500,000.00');
    });

    test('formats kobo remainder', () {
      expect(formatKobo(12345), '₦123.45');
    });

    test('formats zero', () {
      expect(formatKobo(0), '₦0.00');
    });

    test('formats negative amounts with a leading minus', () {
      expect(formatKobo(-4500000), '-₦45,000.00');
    });

    test('can drop the symbol and decimals', () {
      expect(formatKobo(150000000, symbol: false, decimals: false), '1,500,000');
    });
  });

  testWidgets('AmountText renders mono kobo string', (WidgetTester tester) async {
    await tester.pumpWidget(wrapForTest(const AmountText(2500000)));
    expect(find.text('₦25,000.00'), findsOneWidget);
  });

  testWidgets('AmountText emphasises negative amounts in coral', (WidgetTester tester) async {
    await tester.pumpWidget(wrapForTest(const AmountText(-2500000)));
    final Text text = tester.widget(find.byType(Text));
    expect(text.style?.color, CasaPalette.coral);
  });
}
