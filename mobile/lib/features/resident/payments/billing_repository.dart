// Billing repository (billing.md 2). Tenant-scoped. Checkout is IDEMPOTENT: an
// Idempotency-Key is attached so a retry never starts a second payment. The app
// HANDS OFF to the Paystack/web flow (it never captures card data itself).
import '../../../api/api_client.dart';
import '../../../api/envelope.dart';
import 'billing_models.dart';

class BillingRepository {
  BillingRepository(this._client);

  final ApiClient _client;

  /// The resident's own invoices (billing.md InvoicePolicy@viewOwn).
  Future<List<Invoice>> myInvoices() async {
    final ApiListResponse<Invoice> res =
        await _client.getList<Invoice>('/me/invoices', Invoice.fromJson);
    return res.data;
  }

  Future<Invoice> invoice(int id) async {
    final ApiResponse<Invoice> res =
        await _client.getObject<Invoice>('/invoices/$id', Invoice.fromJson);
    return res.data;
  }

  /// Start a checkout (billing.md 3). IDEMPOTENT. Amounts are server-computed;
  /// the client-sent amount is ignored. Returns the authorization_url to hand off.
  Future<CheckoutResult> checkout({required int invoiceId, String channel = 'card'}) async {
    final ApiResponse<CheckoutResult> res = await _client.post<CheckoutResult>(
      '/checkout',
      CheckoutResult.fromJson,
      body: <String, dynamic>{'invoice_id': invoiceId, 'channel': channel},
      idempotent: true,
    );
    return res.data;
  }

  Future<Wallet> wallet(int unitId) async {
    final ApiResponse<Wallet> res =
        await _client.getObject<Wallet>('/wallets/$unitId', Wallet.fromJson);
    return res.data;
  }

  Future<List<WalletEntry>> walletEntries(int unitId) async {
    final ApiListResponse<WalletEntry> res =
        await _client.getList<WalletEntry>('/wallets/$unitId/entries', WalletEntry.fromJson);
    return res.data;
  }

  Future<Arrears> arrears(int unitId) async {
    final ApiResponse<Arrears> res =
        await _client.getObject<Arrears>('/units/$unitId/arrears', Arrears.fromJson);
    return res.data;
  }
}
