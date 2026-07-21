// A single invoice: line items, total, and checkout. The app HANDS OFF to the
// Paystack/web flow (it never captures card data). On a confirmed payment
// success (the invoice returns paid after checkout) it plays ConfettiOnce plus a
// success haptic, the only confetti in the product.
//
// url_launcher GAP (docs/qa/REQUESTS.md): opening the authorization_url in the
// system browser needs the url_launcher plugin, not in the F1 package set. Until
// it lands the handoff sheet shows the link with a copy action and honest copy;
// nothing about the money flow is faked.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../api/api_error.dart';
import '../../../design/design.dart';
import '../common/confetti_once.dart';
import '../common/confirm_sheet.dart';
import '../common/formatting.dart';
import '../common/resident_page.dart';
import '../common/state_views.dart';
import 'billing_controller.dart';
import 'billing_models.dart';

class InvoiceDetailScreen extends ConsumerStatefulWidget {
  const InvoiceDetailScreen({required this.invoiceId, super.key});

  final int invoiceId;

  @override
  ConsumerState<InvoiceDetailScreen> createState() => _InvoiceDetailScreenState();
}

class _InvoiceDetailScreenState extends ConsumerState<InvoiceDetailScreen> {
  bool _busy = false;
  bool _celebrated = false;
  bool _showConfetti = false;

  Future<void> _pay(Invoice invoice) async {
    final bool ok = await showConfirmSheet(
      context,
      title: 'Pay this invoice',
      message: 'We will open a secure checkout to pay the balance on invoice #${invoice.id}.',
      confirmLabel: 'Continue to payment',
      detail: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: <Widget>[
          const Text('Balance'),
          AmountText(invoice.balanceKobo, weight: FontWeight.w600),
        ],
      ),
    );
    if (!ok || !mounted) return;

    setState(() => _busy = true);
    try {
      final CheckoutResult result =
          await ref.read(billingRepositoryProvider).checkout(invoiceId: invoice.id);
      if (!mounted) return;
      setState(() => _busy = false);
      await _handoff(result);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  Future<void> _handoff(CheckoutResult result) async {
    final String? url = result.authorizationUrl;
    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (BuildContext ctx) {
        final CasaColors colors = CasaTheme.of(ctx).colors;
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(CasaSpace.lg),
            child: GlassPanel(
              tier: GlassTier.tier3,
              textHeavy: true,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text('Complete your payment', style: Theme.of(ctx).textTheme.headlineMedium),
                  const SizedBox(height: CasaSpace.sm),
                  Text(
                    'Open this secure link in your browser to finish. This screen updates once the payment clears.',
                    style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall),
                  ),
                  if (url != null) ...<Widget>[
                    const SizedBox(height: CasaSpace.md),
                    SelectableText(
                      url,
                      style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                    ),
                    const SizedBox(height: CasaSpace.lg),
                    CasaButton(
                      label: 'Copy payment link',
                      onPressed: () async {
                        await Clipboard.setData(ClipboardData(text: url));
                        if (ctx.mounted) Navigator.of(ctx).pop();
                      },
                    ),
                  ],
                  const SizedBox(height: CasaSpace.sm),
                  CasaButton(
                    label: 'Done',
                    variant: CasaButtonVariant.ghost,
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
    // Refresh so a cleared payment reflects (and confetti can fire).
    if (mounted) ref.invalidate(invoiceDetailProvider(widget.invoiceId));
  }

  void _maybeCelebrate(Invoice invoice) {
    if (invoice.isPaid && !_celebrated) {
      _celebrated = true;
      WidgetsBinding.instance.addPostFrameCallback((_) async {
        if (!mounted) return;
        await HapticFeedback.mediumImpact();
        setState(() => _showConfetti = true);
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final AsyncValue<Invoice> invoice = ref.watch(invoiceDetailProvider(widget.invoiceId));
    return ResidentPage(
      title: 'Invoice',
      body: Stack(
        children: <Widget>[
          invoice.when(
            loading: () =>
                const Padding(padding: EdgeInsets.all(CasaSpace.lg), child: SkeletonLines(lines: 6)),
            error: (Object e, _) => ResidentErrorState(
              code: e is ApiException ? e.code : ApiErrorCode.unknown,
              onRetry: () => ref.invalidate(invoiceDetailProvider(widget.invoiceId)),
            ),
            data: (Invoice inv) {
              _maybeCelebrate(inv);
              return _detail(context, inv);
            },
          ),
          if (_showConfetti) const Positioned.fill(child: ConfettiOnce()),
        ],
      ),
    );
  }

  Widget _detail(BuildContext context, Invoice inv) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ListView(
      padding: const EdgeInsets.all(CasaSpace.lg),
      children: <Widget>[
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Invoice #${inv.id}', style: Theme.of(context).textTheme.headlineMedium),
                if (inv.dueAt != null) ...<Widget>[
                  const SizedBox(height: 4),
                  Text(
                    inv.isPaid ? 'Paid in full' : 'Due ${formatLocalDate(inv.dueAt)}',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                  ),
                ],
              ],
            ),
            if (inv.isPaid)
              const StatusChip(status: CasaStatus.positive, label: 'Paid')
            else if (inv.isOverdue)
              const StatusChip(status: CasaStatus.caution, label: 'Overdue')
            else
              const StatusChip(status: CasaStatus.info, label: 'Due'),
          ],
        ),
        const SizedBox(height: CasaSpace.lg),
        GlassPanel(
          tier: GlassTier.tier1,
          child: Column(
            children: <Widget>[
              for (final InvoiceItem item in inv.items) ...<Widget>[
                _itemRow(item, colors),
                const Divider(height: CasaSpace.lg),
              ],
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: <Widget>[
                  Text('Total', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w700)),
                  AmountText(inv.amountKobo, weight: FontWeight.w700),
                ],
              ),
              if (!inv.isPaid && inv.balanceKobo != inv.amountKobo) ...<Widget>[
                const SizedBox(height: CasaSpace.sm),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: <Widget>[
                    Text('Balance', style: TextStyle(color: colors.textSecondary)),
                    AmountText(inv.balanceKobo, weight: FontWeight.w600),
                  ],
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: CasaSpace.xl),
        if (!inv.isPaid)
          CasaButton(
            label: 'Pay now',
            icon: Icons.lock_outline,
            loading: _busy,
            onPressed: _busy ? null : () => _pay(inv),
          )
        else
          const Center(
            child: Text('This invoice is settled. Thank you.',
                style: TextStyle(color: CasaPalette.jade, fontSize: CasaTextSizes.bodySmall)),
          ),
      ],
    );
  }

  Widget _itemRow(InvoiceItem item, CasaColors colors) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(item.label, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
              if (item.quantity != null && item.unitPriceKobo != null)
                Text(
                  '${item.quantity} × ${_unit(item.unitPriceKobo!)}',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
            ],
          ),
        ),
        AmountText(item.amountKobo),
      ],
    );
  }

  String _unit(int kobo) => formatKobo(kobo);
}
