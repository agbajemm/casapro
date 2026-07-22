// Live delivery status (ADDENDUM_C C2): the arrived -> custody -> collected
// timeline with the guard-who-handled stamps, the arrival actions (let them up /
// hold / release to a named occupant), the collection proof (receiver + photo),
// and the custody trail that answers a dispute. Entry is never automatic: "let
// them up" and "release" set intent, the gate still runs the badge check at
// handover (deliveries.md 1.1, 3.4).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../api/api_error.dart';
import '../../../../design/design.dart';
import '../../common/confirm_sheet.dart';
import '../../common/formatting.dart';
import '../../common/resident_page.dart';
import '../../common/state_views.dart';
import '../deliveries_controller.dart';
import '../delivery_detail_controller.dart';
import '../delivery_models.dart';
import '../vendor_models.dart';
import 'deliveries_screen.dart' show deliveryStatusChip;
import 'widgets/delivery_status_tracker.dart';
import 'widgets/share_sheet.dart';

class DeliveryDetailScreen extends ConsumerStatefulWidget {
  const DeliveryDetailScreen({required this.deliveryId, super.key});

  final int deliveryId;

  @override
  ConsumerState<DeliveryDetailScreen> createState() => _DeliveryDetailScreenState();
}

class _DeliveryDetailScreenState extends ConsumerState<DeliveryDetailScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(deliveryDetailControllerProvider(widget.deliveryId).notifier).load();
    });
  }

  DeliveryDetailController get _ctrl =>
      ref.read(deliveryDetailControllerProvider(widget.deliveryId).notifier);

  Future<void> _letUp(Delivery d) async {
    final bool ok = await showConfirmSheet(
      context,
      title: 'Let them up?',
      message: 'The courier for ${d.vendor ?? 'your delivery'} will be allowed up to '
          '${d.unitLabel ?? 'your unit'}. The gate still checks them in.',
      confirmLabel: 'Let them up',
      confirmVariant: CasaButtonVariant.positive,
    );
    if (!ok) return;
    await _run(() => _ctrl.release(ReleaseResolution.letUp), 'They can come up now.');
  }

  Future<void> _hold(Delivery d) async {
    final bool ok = await showConfirmSheet(
      context,
      title: 'Hold at the gate?',
      message: 'The gate will keep ${d.vendor ?? 'your delivery'} for you to collect later.',
      confirmLabel: 'Hold at gate',
    );
    if (!ok) return;
    await _run(() => _ctrl.release(ReleaseResolution.holdAtGate), 'We asked the gate to hold it.');
  }

  Future<void> _releaseToHousehold(Delivery d) async {
    final int? occupancyId = await _resolvePrimaryOccupancyId(d);
    if (!mounted) return;
    final HouseholdMember? member = await showModalBottomSheet<HouseholdMember>(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _HouseholdReleaseSheet(occupancyId: occupancyId),
    );
    if (member == null || !mounted) return;
    final bool ok = await showConfirmSheet(
      context,
      title: 'Release to ${member.name}?',
      message: 'Only ${member.name} can collect this, and only after the gate verifies their badge. '
          'This is logged.',
      confirmLabel: 'Release to ${member.name}',
      confirmVariant: CasaButtonVariant.positive,
    );
    if (!ok) return;
    await _run(
      () => _ctrl.release(ReleaseResolution.handToStaff, namedOccupancyId: member.occupancyId),
      'Released to ${member.name}. The gate verifies their badge at handover.',
    );
  }

  /// Resolves the primary occupancy id for the delivery's unit (for the household
  /// picker). Returns null when it cannot be resolved (the sheet then explains).
  Future<int?> _resolvePrimaryOccupancyId(Delivery d) async {
    final List<ResidentOccupancy> occ =
        ref.read(residentOccupanciesProvider).asData?.value ?? const <ResidentOccupancy>[];
    for (final ResidentOccupancy o in occ) {
      if (o.unitId != null && o.unitId == d.unitId) return o.id;
    }
    return occ.isEmpty ? null : occ.first.id;
  }

  Future<void> _run(Future<void> Function() action, String success) async {
    try {
      await action();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(success)));
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(_denialMessage(e)), backgroundColor: CasaPalette.coral),
      );
    }
  }

  /// Honest denial copy. A non-occupant named receiver is rejected by the server
  /// (deliveries.md 3.2 validates the occupant; the handover badge check is the
  /// 403 backstop, checklist item 6); either way the resident sees why.
  String _denialMessage(ApiException e) {
    if (e.fields['named_occupancy_id'] != null) {
      return 'That person is not a registered occupant of your unit, so they cannot receive it.';
    }
    switch (e.code) {
      case ApiErrorCode.forbidden:
        return 'That receiver is not allowed for this delivery.';
      case ApiErrorCode.validationFailed:
        return e.fields.values.isNotEmpty ? e.fields.values.first : 'That action was not accepted.';
      case ApiErrorCode.offline:
        return 'You are offline. We will not change anything until you reconnect.';
      case ApiErrorCode.conflict:
        return 'This delivery has already moved on.';
      default:
        return 'We could not do that just now. Please try again.';
    }
  }

  @override
  Widget build(BuildContext context) {
    final DeliveryDetailState state = ref.watch(deliveryDetailControllerProvider(widget.deliveryId));
    final Delivery? d = state.delivery;
    return ResidentPage(
      title: 'Delivery',
      body: d == null
          ? (state.error != null
              ? ResidentErrorState(code: state.error!, onRetry: _ctrl.load)
              : const ResidentListSkeleton(count: 3))
          : RefreshIndicator(
              onRefresh: _ctrl.refresh,
              child: _content(d),
            ),
    );
  }

  Widget _content(Delivery d) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ListView(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, CasaSpace.xxl),
      children: <Widget>[
        // Header.
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    d.vendor == null || d.vendor!.isEmpty ? 'Delivery' : d.vendor!,
                    style: Theme.of(context).textTheme.headlineMedium,
                  ),
                  if (d.unitLabel != null || d.description != null) ...<Widget>[
                    const SizedBox(height: 2),
                    Text(
                      <String?>[d.unitLabel, d.description].whereType<String>().join('  •  '),
                      style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
                    ),
                  ],
                ],
              ),
            ),
            deliveryStatusChip(d.status),
          ],
        ),
        const SizedBox(height: CasaSpace.lg),

        // Re-share the code while it is still useful.
        if (d.code != null && !d.isCollected) ...<Widget>[
          _ShareCard(delivery: d),
          const SizedBox(height: CasaSpace.lg),
        ],

        // The lifecycle timeline.
        DeliveryStatusTracker(
          current: d.stage,
          priority: d.perishable,
          steps: deliveryStepsFrom(d, (DateTime? dt) => formatLocalTime(dt)),
        ),

        // Arrival actions (entry is never automatic).
        if (d.canAct) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          _ArrivalActions(
            onLetUp: () => _letUp(d),
            onHold: () => _hold(d),
            onRelease: () => _releaseToHousehold(d),
          ),
        ],

        // Collection proof.
        if (d.isCollected) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          _ProofCard(delivery: d),
        ],

        // Custody trail (dispute answer).
        if (d.events.isNotEmpty) ...<Widget>[
          const SizedBox(height: CasaSpace.lg),
          _CustodyTrail(events: d.events),
        ],
      ],
    );
  }
}

class _ShareCard extends StatelessWidget {
  const _ShareCard({required this.delivery});

  final Delivery delivery;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Row(
        children: <Widget>[
          const Icon(Icons.qr_code_2, color: CasaPalette.goldSoft),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Gate code ${delivery.code!.code}',
                    style: TextStyle(
                      color: colors.textPrimary,
                      fontWeight: FontWeight.w600,
                      fontFamily: CasaFonts.mono,
                    )),
                Text('Forward it to your courier',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
              ],
            ),
          ),
          CasaButton(
            label: 'Share',
            variant: CasaButtonVariant.ghost,
            expand: false,
            icon: Icons.ios_share,
            onPressed: () => showDeliveryShareSheet(context, delivery),
          ),
        ],
      ),
    );
  }
}

class _ArrivalActions extends StatelessWidget {
  const _ArrivalActions({required this.onLetUp, required this.onHold, required this.onRelease});

  final VoidCallback onLetUp;
  final VoidCallback onHold;
  final VoidCallback onRelease;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text('This delivery is waiting', style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: CasaSpace.xs),
          Text(
            'Choose what happens. Nothing opens the gate on its own.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.lg),
          CasaButton(label: 'Let them up', variant: CasaButtonVariant.positive, icon: Icons.check, onPressed: onLetUp),
          const SizedBox(height: CasaSpace.sm),
          CasaButton(label: 'Hold at gate for me', variant: CasaButtonVariant.ghost, icon: Icons.inventory_2_outlined, onPressed: onHold),
          const SizedBox(height: CasaSpace.sm),
          CasaButton(label: 'Release to household member', variant: CasaButtonVariant.ghost, icon: Icons.people_outline, onPressed: onRelease),
        ],
      ),
    );
  }
}

class _ProofCard extends StatelessWidget {
  const _ProofCard({required this.delivery});

  final Delivery delivery;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final CollectionProof? proof = delivery.proof;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              const Icon(Icons.verified_outlined, color: CasaPalette.jade),
              const SizedBox(width: CasaSpace.sm),
              Text('Collected', style: Theme.of(context).textTheme.titleMedium),
              const Spacer(),
              if (delivery.collectedAt != null)
                Text(formatLocalDateTime(delivery.collectedAt),
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
            ],
          ),
          const SizedBox(height: CasaSpace.md),
          Text(
            proof?.receivedByName == null
                ? 'Received at the gate.'
                : 'Received by ${proof!.receivedByName}',
            style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600),
          ),
          if (proof?.badgeVerified ?? false) ...<Widget>[
            const SizedBox(height: CasaSpace.xs),
            const StatusChip(status: CasaStatus.positive, label: 'Badge verified'),
          ],
          if (delivery.proofPhotoUrl != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.network(
                delivery.proofPhotoUrl!,
                height: 180,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _proofPhotoFallback(colors),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _proofPhotoFallback(CasaColors colors) => Container(
        height: 120,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: colors.fill1, borderRadius: BorderRadius.circular(12)),
        child: Text('Parcel photo unavailable',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
      );
}

class _CustodyTrail extends StatelessWidget {
  const _CustodyTrail({required this.events});

  final List<DeliveryEvent> events;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text('Custody trail', style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: CasaSpace.xs),
          Text('Every step is logged, so a dispute can be answered.',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
          const SizedBox(height: CasaSpace.md),
          for (final DeliveryEvent e in events)
            Padding(
              padding: const EdgeInsets.only(bottom: CasaSpace.sm),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Icon(Icons.circle, size: 8, color: colors.textSecondary),
                  ),
                  const SizedBox(width: CasaSpace.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(_eventLabel(e.type),
                            style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                        Text(
                          <String?>[
                            if (e.actorName != null) 'by ${e.actorName}',
                            if (e.at != null) formatLocalDateTime(e.at),
                            e.note,
                          ].whereType<String>().join('  •  '),
                          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  String _eventLabel(String type) {
    final String bare = type.replaceFirst('delivery.', '');
    switch (bare) {
      case 'expected':
        return 'Expected';
      case 'arrived':
        return 'Arrived at the gate';
      case 'in_custody':
        return 'Taken into custody';
      case 'out_for_handover':
        return 'Out for handover';
      case 'collected':
        return 'Collected';
      case 'held':
        return 'Held at the gate';
      case 'released':
        return 'Released';
      default:
        return bare.replaceAll('_', ' ');
    }
  }
}

/// The bottom sheet listing household members to release a held parcel to.
class _HouseholdReleaseSheet extends ConsumerWidget {
  const _HouseholdReleaseSheet({required this.occupancyId});

  final int? occupancyId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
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
              Text('Release to whom?', style: Theme.of(context).textTheme.headlineMedium),
              const SizedBox(height: CasaSpace.xs),
              Text(
                'Only a registered household member can be named. The gate verifies their badge at handover.',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
              const SizedBox(height: CasaSpace.lg),
              if (occupancyId == null)
                Text('We could not load your household. Try again shortly.',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall))
              else
                _MemberList(occupancyId: occupancyId!),
            ],
          ),
        ),
      ),
    );
  }
}

class _MemberList extends ConsumerWidget {
  const _MemberList({required this.occupancyId});

  final int occupancyId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final AsyncValue<List<HouseholdMember>> members = ref.watch(householdMembersProvider(occupancyId));
    return members.when(
      loading: () => const Skeleton(height: 56, radius: 14),
      error: (_, _) => Text('We could not load your household members.',
          style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall)),
      data: (List<HouseholdMember> list) {
        if (list.isEmpty) {
          return Text('No household members are registered yet.',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall));
        }
        return Column(
          children: <Widget>[
            for (final HouseholdMember m in list)
              Padding(
                padding: const EdgeInsets.only(bottom: CasaSpace.sm),
                child: GlassPanel(
                  tier: GlassTier.tier1,
                  onTap: () => Navigator.of(context).pop(m),
                  child: Row(
                    children: <Widget>[
                      const Icon(Icons.person_outline, color: CasaPalette.goldSoft),
                      const SizedBox(width: CasaSpace.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Text(m.name,
                                style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                            Text(m.roleLabel,
                                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
                          ],
                        ),
                      ),
                      Icon(Icons.chevron_right, color: colors.textSecondary),
                    ],
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}
