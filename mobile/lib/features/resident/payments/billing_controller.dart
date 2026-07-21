// BillingController: the resident's invoices. Money is never cached to disk;
// offline shows the honest offline state. Screens render every amount through
// AmountText (kobo).
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../core/config/providers.dart';
import 'billing_models.dart';
import 'billing_repository.dart';

final billingRepositoryProvider = Provider<BillingRepository>(
  (Ref ref) => BillingRepository(ref.watch(apiClientProvider)),
);

class BillingState {
  const BillingState({this.invoices = const <Invoice>[], this.loading = false, this.error});

  final List<Invoice> invoices;
  final bool loading;
  final ApiErrorCode? error;

  bool get isEmpty => invoices.isEmpty && !loading && error == null;

  /// The sum of outstanding balances in kobo (calm headline number).
  int get outstandingKobo => invoices.fold<int>(0, (int sum, Invoice i) => sum + (i.isPaid ? 0 : i.balanceKobo));

  List<Invoice> get outstanding => <Invoice>[for (final Invoice i in invoices) if (!i.isPaid) i];

  BillingState copyWith({List<Invoice>? invoices, bool? loading, ApiErrorCode? error, bool clearError = false}) {
    return BillingState(
      invoices: invoices ?? this.invoices,
      loading: loading ?? this.loading,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class BillingController extends Notifier<BillingState> {
  BillingRepository get _repo => ref.read(billingRepositoryProvider);

  @override
  BillingState build() => const BillingState();

  Future<void> load() async {
    if (state.loading) return;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final List<Invoice> invoices = await _repo.myInvoices();
      state = state.copyWith(invoices: invoices, loading: false, clearError: true);
    } on ApiException catch (e) {
      state = state.copyWith(loading: false, error: e.code);
    }
  }
}

final billingControllerProvider =
    NotifierProvider<BillingController, BillingState>(BillingController.new);

final invoiceDetailProvider = FutureProvider.autoDispose.family<Invoice, int>((ref, int id) {
  return ref.watch(billingRepositoryProvider).invoice(id);
});
