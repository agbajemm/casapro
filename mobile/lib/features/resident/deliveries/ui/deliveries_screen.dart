// The resident's deliveries: the live list with status, food priority and the
// offline "last known as of" stamp, a primary action to expect a delivery, and a
// route into saved vendors. Offline shows the last known states read-only,
// clearly timestamped (F6 DoD, never a silent stale read).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../design/design.dart';
import '../../common/formatting.dart';
import '../../common/resident_page.dart';
import '../../common/state_views.dart';
import '../deliveries_controller.dart';
import '../delivery_detail_controller.dart';
import '../delivery_models.dart';
import 'delivery_detail_screen.dart';
import 'expect_delivery_screen.dart';
import 'saved_vendors_screen.dart';

class DeliveriesScreen extends ConsumerStatefulWidget {
  const DeliveriesScreen({super.key});

  @override
  ConsumerState<DeliveriesScreen> createState() => _DeliveriesScreenState();
}

class _DeliveriesScreenState extends ConsumerState<DeliveriesScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(deliveriesControllerProvider.notifier).load();
    });
  }

  Future<void> _expect() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => const ExpectDeliveryScreen()),
    );
  }

  void _openDetail(Delivery d) {
    ref.read(deliveryDetailControllerProvider(d.id).notifier).seed(d);
    Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => DeliveryDetailScreen(deliveryId: d.id)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final DeliveriesState state = ref.watch(deliveriesControllerProvider);
    return ResidentPage(
      title: 'Deliveries',
      actions: <Widget>[
        IconButton(
          tooltip: 'Saved vendors',
          icon: const Icon(Icons.bookmark_border),
          onPressed: () => Navigator.of(context).push<void>(
            MaterialPageRoute<void>(builder: (_) => const SavedVendorsScreen()),
          ),
        ),
      ],
      floatingAction: FloatingActionButton.extended(
        onPressed: _expect,
        backgroundColor: CasaPalette.gold,
        foregroundColor: CasaPalette.ink,
        icon: const Icon(Icons.add),
        label: const Text('Expect a delivery'),
      ),
      body: _body(state),
    );
  }

  Widget _body(DeliveriesState state) {
    if (state.loading && state.deliveries.isEmpty) return const ResidentListSkeleton();
    if (state.error != null && state.deliveries.isEmpty) {
      return ResidentErrorState(
        code: state.error!,
        onRetry: () => ref.read(deliveriesControllerProvider.notifier).load(),
      );
    }
    if (state.isEmpty) {
      return ResidentMessageState(
        icon: Icons.local_shipping_outlined,
        title: 'No deliveries yet',
        message: 'Expect a delivery to share a gate code with your courier and track it here.',
        actionLabel: 'Expect a delivery',
        onAction: _expect,
      );
    }
    return RefreshIndicator(
      onRefresh: () => ref.read(deliveriesControllerProvider.notifier).load(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, 96),
        children: <Widget>[
          if (state.fromCache)
            Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.md),
              child: SyncStamp(
                label: 'Last known as of ${formatRelative(state.cachedAt)}',
                warn: true,
              ),
            ),
          for (final Delivery d in state.deliveries) ...<Widget>[
            _DeliveryTile(delivery: d, onTap: () => _openDetail(d)),
            const SizedBox(height: CasaSpace.md),
          ],
        ],
      ),
    );
  }
}

class _DeliveryTile extends StatelessWidget {
  const _DeliveryTile({required this.delivery, required this.onTap});

  final Delivery delivery;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Expanded(
                child: Text(
                  delivery.vendor == null || delivery.vendor!.isEmpty ? 'Delivery' : delivery.vendor!,
                  style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
                ),
              ),
              deliveryStatusChip(delivery.status),
            ],
          ),
          const SizedBox(height: 4),
          Row(
            children: <Widget>[
              Expanded(
                child: Text(
                  <String?>[
                    if (delivery.unitLabel != null) delivery.unitLabel,
                    if (delivery.createdAt != null) 'Added ${formatRelative(delivery.createdAt)}',
                  ].whereType<String>().join('  •  '),
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ),
              if (delivery.perishable)
                const Padding(
                  padding: EdgeInsets.only(left: CasaSpace.sm),
                  child: StatusChip(
                    status: CasaStatus.caution,
                    label: 'Food',
                    icon: Icons.local_fire_department,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// The status chip for a delivery lifecycle status (colour + icon + word, never
/// colour alone, SYNTHESIS 2.5).
StatusChip deliveryStatusChip(DeliveryStatus status) {
  switch (status) {
    case DeliveryStatus.collected:
      return const StatusChip(status: CasaStatus.positive, label: 'Collected');
    case DeliveryStatus.arrived:
      return const StatusChip(status: CasaStatus.caution, label: 'At the gate', icon: Icons.notifications_active);
    case DeliveryStatus.inCustody:
      return const StatusChip(status: CasaStatus.info, label: 'In custody');
    case DeliveryStatus.outForHandover:
      return const StatusChip(status: CasaStatus.info, label: 'Out for handover');
    case DeliveryStatus.expected:
    case DeliveryStatus.unknown:
      return const StatusChip(status: CasaStatus.info, label: 'Expected');
  }
}
