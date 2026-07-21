// Billing DTOs (billing.md 3). All money is integer kobo (CONVENTIONS.md) and is
// only ever rendered through AmountText. No invoice or statement is cached to
// disk (SECURITY.md F-mobile 11).
import '../../../api/models/json.dart';

class InvoiceItem {
  const InvoiceItem({
    required this.id,
    required this.label,
    required this.amountKobo,
    this.basis,
    this.quantity,
    this.unitPriceKobo,
  });

  final int id;
  final String label;
  final int amountKobo;
  final String? basis;
  final num? quantity;
  final int? unitPriceKobo;

  factory InvoiceItem.fromJson(Map<String, dynamic> json) => InvoiceItem(
        id: asInt(json['id']),
        label: asString(json['label']),
        amountKobo: asInt(json['amount']),
        basis: json['basis'] as String?,
        quantity: json['quantity'] as num?,
        unitPriceKobo: asIntOrNull(json['unit_price']),
      );
}

class Invoice {
  const Invoice({
    required this.id,
    required this.status,
    required this.amountKobo,
    required this.balanceKobo,
    this.unitId,
    this.dueAt,
    this.items = const <InvoiceItem>[],
  });

  final int id;

  /// draft / pending / overdue / paid / part_paid.
  final String status;
  final int amountKobo;
  final int balanceKobo;
  final int? unitId;
  final DateTime? dueAt;
  final List<InvoiceItem> items;

  bool get isPaid => status.toLowerCase() == 'paid' || balanceKobo <= 0;
  bool get isOverdue => status.toLowerCase() == 'overdue';

  factory Invoice.fromJson(Map<String, dynamic> json) => Invoice(
        id: asInt(json['id']),
        status: asString(json['status'], fallback: 'pending'),
        amountKobo: asInt(json['amount']),
        balanceKobo: asInt(json['balance'], fallback: asInt(json['amount'])),
        unitId: asIntOrNull(json['unit_id']),
        dueAt: asDateTime(json['due_at']),
        items: <InvoiceItem>[for (final Map<String, dynamic> m in asMapList(json['items'])) InvoiceItem.fromJson(m)],
      );
}

class CheckoutResult {
  const CheckoutResult({
    required this.paymentId,
    required this.reference,
    required this.amountKobo,
    required this.status,
    this.channel,
    this.authorizationUrl,
  });

  final int paymentId;
  final String reference;
  final int amountKobo;
  final String status;
  final String? channel;
  final String? authorizationUrl;

  factory CheckoutResult.fromJson(Map<String, dynamic> json) => CheckoutResult(
        paymentId: asInt(json['payment_id']),
        reference: asString(json['reference']),
        amountKobo: asInt(json['amount']),
        status: asString(json['status'], fallback: 'pending'),
        channel: json['channel'] as String?,
        authorizationUrl: json['authorization_url'] as String?,
      );
}

class WalletEntry {
  const WalletEntry({
    required this.id,
    required this.entryType,
    required this.amountKobo,
    this.reference,
    this.balanceAfterKobo,
    this.postedAt,
  });

  final int id;

  /// credit / debit.
  final String entryType;
  final int amountKobo;
  final String? reference;
  final int? balanceAfterKobo;
  final DateTime? postedAt;

  bool get isCredit => entryType.toLowerCase() == 'credit';

  factory WalletEntry.fromJson(Map<String, dynamic> json) => WalletEntry(
        id: asInt(json['id']),
        entryType: asString(json['entry_type'], fallback: 'debit'),
        amountKobo: asInt(json['amount']),
        reference: json['reference'] as String?,
        balanceAfterKobo: asIntOrNull(json['balance_after']),
        postedAt: asDateTime(json['posted_at']),
      );
}

class Wallet {
  const Wallet({required this.unitId, required this.balanceKobo, this.entries = const <WalletEntry>[]});

  final int unitId;
  final int balanceKobo;
  final List<WalletEntry> entries;

  factory Wallet.fromJson(Map<String, dynamic> json) => Wallet(
        unitId: asInt(json['unit_id']),
        balanceKobo: asInt(json['balance']),
        entries: <WalletEntry>[for (final Map<String, dynamic> m in asMapList(json['entries'])) WalletEntry.fromJson(m)],
      );
}

class Arrears {
  const Arrears({
    required this.unitId,
    required this.balanceKobo,
    this.oldestDueAt,
    this.penaltyKobo = 0,
    this.invoices = const <Invoice>[],
  });

  final int unitId;
  final int balanceKobo;
  final DateTime? oldestDueAt;
  final int penaltyKobo;
  final List<Invoice> invoices;

  bool get isClear => balanceKobo <= 0;

  factory Arrears.fromJson(Map<String, dynamic> json) => Arrears(
        unitId: asInt(json['unit_id']),
        balanceKobo: asInt(json['balance']),
        oldestDueAt: asDateTime(json['oldest_due_at']),
        penaltyKobo: asInt(json['penalty_accrued']),
        invoices: <Invoice>[for (final Map<String, dynamic> m in asMapList(json['invoices'])) Invoice.fromJson(m)],
      );
}
