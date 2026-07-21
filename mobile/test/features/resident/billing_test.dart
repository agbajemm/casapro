// Money / AmountText usage tests (F2 DoD): invoice amounts parse as integer
// kobo, the outstanding total sums unpaid balances, and money renders through
// AmountText (kobo-aware NGN), never a raw number.
import 'package:casapro_app/design/design.dart';
import 'package:casapro_app/features/resident/payments/billing_controller.dart';
import 'package:casapro_app/features/resident/payments/billing_models.dart';
import 'package:flutter_test/flutter_test.dart';

import '../../helpers.dart';

void main() {
  test('Invoice parses integer-kobo amount and balance', () {
    final Invoice invoice = Invoice.fromJson(<String, dynamic>{
      'id': 4821,
      'status': 'overdue',
      'amount': 15000000,
      'balance': 15000000,
      'due_at': '2026-07-01T00:00:00Z',
      'items': <Map<String, dynamic>>[
        <String, dynamic>{'id': 1, 'label': 'Service charge Q3', 'amount': 12000000},
        <String, dynamic>{'id': 2, 'label': 'Security levy', 'amount': 3000000},
      ],
    });
    expect(invoice.amountKobo, 15000000);
    expect(invoice.balanceKobo, 15000000);
    expect(invoice.isOverdue, isTrue);
    expect(invoice.isPaid, isFalse);
    expect(invoice.items.length, 2);
  });

  test('outstanding total sums only unpaid balances', () {
    const BillingState state = BillingState(
      invoices: <Invoice>[
        Invoice(id: 1, status: 'overdue', amountKobo: 15000000, balanceKobo: 15000000),
        Invoice(id: 2, status: 'paid', amountKobo: 5000000, balanceKobo: 0),
        Invoice(id: 3, status: 'pending', amountKobo: 2000000, balanceKobo: 2000000),
      ],
    );
    expect(state.outstandingKobo, 17000000);
    expect(state.outstanding.length, 2);
  });

  testWidgets('an invoice balance renders through AmountText as NGN kobo',
      (WidgetTester tester) async {
    const Invoice invoice = Invoice(id: 4821, status: 'overdue', amountKobo: 15000000, balanceKobo: 15000000);
    await tester.pumpWidget(wrapForTest(AmountText(invoice.balanceKobo)));
    expect(find.text('₦150,000.00'), findsOneWidget);
  });
}
