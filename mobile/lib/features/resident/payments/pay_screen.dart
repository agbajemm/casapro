// The Pay tab frame body: a calm outstanding-total headline, the resident's
// invoices, and a way into wallet and arrears. Money is calm (no confetti here;
// confetti fires only on a confirmed payment success). Every amount is
// AmountText in kobo.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../common/formatting.dart';
import '../common/state_views.dart';
import 'billing_controller.dart';
import 'billing_models.dart';
import 'invoice_detail_screen.dart';

class PayScreen extends ConsumerStatefulWidget {
  const PayScreen({super.key});

  @override
  ConsumerState<PayScreen> createState() => _PayScreenState();
}

class _PayScreenState extends ConsumerState<PayScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(billingControllerProvider.notifier).load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final BillingState state = ref.watch(billingControllerProvider);

    if (state.loading && state.invoices.isEmpty) {
      return const ResidentListSkeleton();
    }
    if (state.error != null && state.invoices.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(billingControllerProvider.notifier).load(),
      );
    }

    return RefreshIndicator(
      onRefresh: () => ref.read(billingControllerProvider.notifier).load(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, CasaSpace.xl),
        children: <Widget>[
          _OutstandingHeader(kobo: state.outstandingKobo, clear: state.outstandingKobo <= 0),
          const SizedBox(height: CasaSpace.xl),
          if (state.isEmpty)
            const ResidentMessageState(
              icon: Icons.receipt_long,
              title: 'Nothing due',
              message: 'When the estate issues an invoice it appears here, ready to pay.',
            )
          else ...<Widget>[
            Text('Invoices', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
            const SizedBox(height: CasaSpace.sm),
            for (final Invoice inv in state.invoices) ...<Widget>[
              _InvoiceTile(
                invoice: inv,
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(builder: (_) => InvoiceDetailScreen(invoiceId: inv.id)),
                ),
              ),
              const SizedBox(height: CasaSpace.md),
            ],
          ],
        ],
      ),
    );
  }
}

class _OutstandingHeader extends StatelessWidget {
  const _OutstandingHeader({required this.kobo, required this.clear});

  final int kobo;
  final bool clear;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(
            clear ? 'You are all paid up' : 'Outstanding',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.xs),
          if (clear)
            const StatusChip(status: CasaStatus.positive, label: 'Nothing due')
          else
            AmountText(kobo, size: CasaTextSizes.display, weight: FontWeight.w600),
        ],
      ),
    );
  }
}

class _InvoiceTile extends StatelessWidget {
  const _InvoiceTile({required this.invoice, required this.onTap});

  final Invoice invoice;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onTap,
      child: Row(
        children: <Widget>[
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Invoice #${invoice.id}',
                    style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                if (invoice.dueAt != null) ...<Widget>[
                  const SizedBox(height: 2),
                  Text(
                    invoice.isPaid ? 'Paid' : 'Due ${formatLocalDate(invoice.dueAt)}',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                  ),
                ],
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: <Widget>[
              AmountText(invoice.isPaid ? invoice.amountKobo : invoice.balanceKobo),
              const SizedBox(height: 4),
              if (invoice.isPaid)
                const StatusChip(status: CasaStatus.positive, label: 'Paid')
              else if (invoice.isOverdue)
                const StatusChip(status: CasaStatus.caution, label: 'Overdue')
              else
                const StatusChip(status: CasaStatus.info, label: 'Due'),
            ],
          ),
        ],
      ),
    );
  }
}
