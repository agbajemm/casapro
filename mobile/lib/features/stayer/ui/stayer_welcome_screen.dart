// The stayer Welcome pack: one stacked screen (SYNTHESIS 2.4) rendered from
// `GET /stay/{booking}`. STAYER badge, gate code big plus QR, WiFi card with
// reveal-on-hold and a native WiFi QR, and one-tap house rules. Every credential
// shows its expiry; at checkout the card renders a designed end-of-stay state and
// every credential reads as expired.
//
// Loading is skeletons (never a full-page spinner), offline and error are
// designed states with a retry, and a "last synced" stamp is always shown. All
// motion collapses to fades under reduce-motion.
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';
import '../models/stay_models.dart';
import '../qr/casa_qr.dart';
import '../state/stay_controller.dart';
import 'house_rules_sheet.dart';
import 'wifi_card_view.dart';

class StayerWelcomeScreen extends ConsumerStatefulWidget {
  const StayerWelcomeScreen({required this.bookingId, super.key});

  final int bookingId;

  @override
  ConsumerState<StayerWelcomeScreen> createState() => _StayerWelcomeScreenState();
}

class _StayerWelcomeScreenState extends ConsumerState<StayerWelcomeScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(stayControllerProvider.notifier).load(widget.bookingId);
    });
  }

  Future<void> _refresh() =>
      ref.read(stayControllerProvider.notifier).load(widget.bookingId, refresh: true);

  @override
  Widget build(BuildContext context) {
    final StayViewState state = ref.watch(stayControllerProvider);

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        title: const Text('Your stay'),
      ),
      extendBodyBehindAppBar: true,
      body: AmbientField(
        child: SafeArea(
          child: RefreshIndicator(
            onRefresh: _refresh,
            child: _body(context, state),
          ),
        ),
      ),
    );
  }

  Widget _body(BuildContext context, StayViewState state) {
    if (state.isLoading) {
      return ListView(
        padding: const EdgeInsets.all(CasaSpace.lg),
        children: const <Widget>[
          Skeleton(height: 120, radius: 24),
          SizedBox(height: CasaSpace.lg),
          Skeleton(height: 180, radius: 24),
          SizedBox(height: CasaSpace.lg),
          Skeleton(height: 140, radius: 24),
        ],
      );
    }

    if (state.session == null) {
      if (state.isOffline) {
        return _MessageState(
          icon: Icons.wifi_off,
          title: 'You are offline',
          subtitle: 'We will show your welcome pack as soon as you reconnect.',
          onRetry: _refresh,
        );
      }
      return _MessageState(
        icon: Icons.error_outline,
        title: 'We could not load your stay',
        subtitle: state.errorMessage ?? 'Please try again in a moment.',
        onRetry: _refresh,
      );
    }

    final StaySession session = state.session!;
    return ListView(
      padding: const EdgeInsets.all(CasaSpace.lg),
      children: <Widget>[
        if (state.isOffline) const _OfflineRibbon(),
        _StatusHeader(session: session),
        const SizedBox(height: CasaSpace.lg),
        if (session.isCheckedOut)
          _EndOfStay(session: session)
        else if (session.isCheckedIn)
          ..._checkedInStack(context, session)
        else
          _PreStay(session: session),
        const SizedBox(height: CasaSpace.xl),
        _SyncStamp(at: state.lastSyncedAt),
        const SizedBox(height: CasaSpace.xl),
      ],
    );
  }

  List<Widget> _checkedInStack(BuildContext context, StaySession session) {
    final StayProvisioning prov = session.provisioning!;
    return <Widget>[
      if (prov.badge != null) ...<Widget>[
        _BadgeCard(badge: prov.badge!),
        const SizedBox(height: CasaSpace.lg),
      ],
      if (prov.gateCode != null) ...<Widget>[
        _GateCodeCard(gateCode: prov.gateCode!),
        const SizedBox(height: CasaSpace.lg),
      ],
      if (prov.wifiCard != null) ...<Widget>[
        WifiCardView(card: prov.wifiCard!),
        const SizedBox(height: CasaSpace.lg),
      ],
      _HouseRulesCard(session: session),
      if (prov.welcomePack != null) ...<Widget>[
        const SizedBox(height: CasaSpace.lg),
        _WelcomeInfoCard(pack: prov.welcomePack!),
      ],
    ];
  }
}

// ---- Expiry treatment (visible on every credential) ------------------------

/// A visible expiry chip: color plus icon plus word (never color alone). Reads
/// "Expired" once past the window, otherwise "Valid until {local time}".
class ExpiryChip extends StatelessWidget {
  const ExpiryChip({required this.expiresAt, this.expiredOverride = false, super.key});

  final DateTime? expiresAt;

  /// Force the expired treatment (used at checkout even before the clock passes).
  final bool expiredOverride;

  bool get _expired {
    if (expiredOverride) return true;
    final DateTime? e = expiresAt;
    return e != null && DateTime.now().toUtc().isAfter(e);
  }

  @override
  Widget build(BuildContext context) {
    if (_expired) {
      return const StatusChip(status: CasaStatus.negative, label: 'Expired', icon: Icons.timer_off_outlined);
    }
    final DateTime? e = expiresAt;
    if (e == null) {
      return const StatusChip(status: CasaStatus.neutral, label: 'No expiry set');
    }
    return StatusChip(status: CasaStatus.caution, label: 'Valid until ${_fmt(e)}', icon: Icons.schedule);
  }
}

String _fmt(DateTime utc) {
  final DateTime l = utc.toLocal();
  final String hh = l.hour.toString().padLeft(2, '0');
  final String mm = l.minute.toString().padLeft(2, '0');
  final String dd = l.day.toString().padLeft(2, '0');
  final String mo = l.month.toString().padLeft(2, '0');
  return '$dd/$mo $hh:$mm';
}

// ---- Header + status -------------------------------------------------------

class _StatusHeader extends StatelessWidget {
  const _StatusHeader({required this.session});

  final StaySession session;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String name = session.provisioning?.badge?.name ?? 'there';
    final String first = name.split(' ').first;

    final (String, CasaStatus, String) verdict = switch (session.status) {
      StayStatus.checkedIn => ('You are checked in', CasaStatus.positive, 'Everything you need for your stay is below.'),
      StayStatus.confirmed => ('Your stay is booked', CasaStatus.info, 'A couple of quick steps before check-in.'),
      StayStatus.checkedOut => ('Your stay has ended', CasaStatus.neutral, 'Thank you for staying with us.'),
      StayStatus.cancelled => ('This booking was cancelled', CasaStatus.negative, 'Contact your host if this looks wrong.'),
      StayStatus.unknown => ('Your stay', CasaStatus.neutral, ''),
    };

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Text('Welcome, $first', style: Theme.of(context).textTheme.displaySmall),
        const SizedBox(height: CasaSpace.sm),
        Row(
          children: <Widget>[
            StatusChip(status: verdict.$2, label: verdict.$1),
          ],
        ),
        if (verdict.$3.isNotEmpty) ...<Widget>[
          const SizedBox(height: CasaSpace.sm),
          Text(
            verdict.$3,
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
        ],
      ],
    );
  }
}

// ---- STAYER badge card -----------------------------------------------------

class _BadgeCard extends StatelessWidget {
  const _BadgeCard({required this.badge});

  final StayBadge badge;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String? qrPayload = badge.verifyUrl ?? badge.token;

    return GlassPanel(
      tier: GlassTier.tier3,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              const StatusChip(status: CasaStatus.info, label: 'STAYER', icon: Icons.badge_outlined),
              const Spacer(),
              ExpiryChip(expiresAt: badge.expiresAt),
            ],
          ),
          const SizedBox(height: CasaSpace.md),
          Text(badge.name, style: Theme.of(context).textTheme.headlineMedium),
          if (badge.unitLabel != null || badge.estate != null) ...<Widget>[
            const SizedBox(height: CasaSpace.xs),
            Text(
              <String?>[badge.unitLabel, badge.estate].whereType<String>().join('  ·  '),
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
            ),
          ],
          if (qrPayload != null) ...<Widget>[
            const SizedBox(height: CasaSpace.lg),
            Center(child: CasaQr(data: qrPayload, size: 168, semanticLabel: 'Badge verification QR')),
            const SizedBox(height: CasaSpace.sm),
            Center(
              child: Text(
                'Show this at the gate to verify your stay.',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

// ---- Gate code card --------------------------------------------------------

class _GateCodeCard extends StatelessWidget {
  const _GateCodeCard({required this.gateCode});

  final StayGateCode gateCode;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String? qrPayload = gateCode.qrToken;

    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Text('Gate code', style: Theme.of(context).textTheme.titleLarge),
              const Spacer(),
              ExpiryChip(expiresAt: gateCode.windowEnd),
            ],
          ),
          const SizedBox(height: CasaSpace.md),
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: <Widget>[
              Expanded(
                child: SelectableText(
                  _spaced(gateCode.code),
                  style: const TextStyle(
                    fontFamily: CasaFonts.mono,
                    fontSize: 40,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 6,
                    color: CasaPalette.goldSoft,
                  ),
                ),
              ),
              IconButton(
                icon: const Icon(Icons.copy_outlined, color: CasaPalette.goldSoft),
                tooltip: 'Copy code',
                onPressed: () {
                  Clipboard.setData(ClipboardData(text: gateCode.code));
                  HapticFeedback.selectionClick();
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Gate code copied')),
                  );
                },
              ),
            ],
          ),
          if (qrPayload != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Center(child: CasaQr(data: qrPayload, size: 180, semanticLabel: 'Gate code QR')),
          ],
          const SizedBox(height: CasaSpace.sm),
          Text(
            'Enter this at the gate keypad, or scan the QR at the reader.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
        ],
      ),
    );
  }

  String _spaced(String code) {
    // Group a 6-digit code as "480 912" for readability.
    if (code.length == 6) return '${code.substring(0, 3)} ${code.substring(3)}';
    return code;
  }
}

// ---- House rules -----------------------------------------------------------

class _HouseRulesCard extends ConsumerWidget {
  const _HouseRulesCard({required this.session});

  final StaySession session;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool accepted = session.houseRulesAccepted;
    final bool ackRequired = session.provisioning?.welcomePack?.houseRulesAckRequired ?? true;
    final bool busy = ref.watch(stayControllerProvider).houseRulesBusy;

    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Text('House rules', style: Theme.of(context).textTheme.titleMedium),
              const Spacer(),
              if (accepted)
                const StatusChip(status: CasaStatus.positive, label: 'Accepted', icon: Icons.verified_outlined)
              else
                const StatusChip(status: CasaStatus.caution, label: 'Action needed'),
            ],
          ),
          const SizedBox(height: CasaSpace.sm),
          Text(
            accepted
                ? 'Thank you. Your acceptance is on file.'
                : 'Please read and accept the house rules for your stay.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
          if (!accepted && ackRequired) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            CasaButton(
              label: 'Read and accept',
              variant: CasaButtonVariant.positive,
              loading: busy,
              onPressed: busy
                  ? null
                  : () => showHouseRulesSheet(
                        context,
                        ref,
                        bookingId: session.bookingId,
                        signatureDefault: session.provisioning?.badge?.name ?? '',
                      ),
            ),
          ],
        ],
      ),
    );
  }
}

// ---- Welcome info ----------------------------------------------------------

class _WelcomeInfoCard extends StatelessWidget {
  const _WelcomeInfoCard({required this.pack});

  final WelcomePack pack;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String instructions = _stripHtml(pack.checkinInstructionsHtml);

    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text('Good to know', style: Theme.of(context).textTheme.titleMedium),
          if (instructions.isNotEmpty) ...<Widget>[
            const SizedBox(height: CasaSpace.sm),
            Text(
              instructions,
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
            ),
          ],
          if (pack.amenities.isNotEmpty) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Wrap(
              spacing: CasaSpace.sm,
              runSpacing: CasaSpace.sm,
              children: <Widget>[
                for (final String a in pack.amenities)
                  StatusChip(status: CasaStatus.neutral, label: a, icon: Icons.check),
              ],
            ),
          ],
          if (pack.supportPhone != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Row(
              children: <Widget>[
                const Icon(Icons.support_agent, size: 18, color: CasaPalette.goldSoft),
                const SizedBox(width: CasaSpace.sm),
                Text(
                  'Support: ${pack.supportPhone}',
                  style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

// ---- Pre-stay (before check-in) --------------------------------------------

class _PreStay extends StatelessWidget {
  const _PreStay({required this.session});

  final StaySession session;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool identityDone = (session.identityStep ?? '').toLowerCase() == 'done';
    final bool rulesDone = session.houseRulesAccepted;

    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text('Before you check in', style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: CasaSpace.sm),
          Text(
            'Your gate code, badge and WiFi appear here the moment you check in.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.md),
          _StepRow(done: identityDone, label: 'Verify your identity'),
          const SizedBox(height: CasaSpace.sm),
          _StepRow(done: rulesDone, label: 'Accept the house rules'),
          if (session.checkIn != null) ...<Widget>[
            const SizedBox(height: CasaSpace.md),
            Text(
              'Check-in from ${_fmt(session.checkIn!)}.',
              style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
            ),
          ],
        ],
      ),
    );
  }
}

class _StepRow extends StatelessWidget {
  const _StepRow({required this.done, required this.label});

  final bool done;
  final String label;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Row(
      children: <Widget>[
        Icon(
          done ? Icons.check_circle : Icons.radio_button_unchecked,
          size: 20,
          color: done ? CasaPalette.jade : colors.textSecondary,
        ),
        const SizedBox(width: CasaSpace.sm),
        Text(label, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.bodySmall)),
      ],
    );
  }
}

// ---- Checkout / end of stay ------------------------------------------------

class _EndOfStay extends StatelessWidget {
  const _EndOfStay({required this.session});

  final StaySession session;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier2,
      textHeavy: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              const Icon(Icons.waving_hand_outlined, color: CasaPalette.goldSoft),
              const SizedBox(width: CasaSpace.sm),
              Text('Checked out', style: Theme.of(context).textTheme.titleLarge),
            ],
          ),
          const SizedBox(height: CasaSpace.md),
          Text(
            'Your gate code, badge and WiFi for this stay are now closed. We hope you enjoyed your visit.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.md),
          const Row(
            children: <Widget>[
              ExpiryChip(expiresAt: null, expiredOverride: true),
            ],
          ),
        ],
      ),
    );
  }
}

// ---- Shared small widgets --------------------------------------------------

class _OfflineRibbon extends StatelessWidget {
  const _OfflineRibbon();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: CasaSpace.md),
      child: GlassPanel(
        tier: GlassTier.tier1,
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        child: Row(
          children: const <Widget>[
            Icon(Icons.wifi_off, size: 18, color: CasaPalette.amber),
            SizedBox(width: CasaSpace.sm),
            Expanded(
              child: Text(
                'You are offline. Showing the last details we loaded.',
                style: TextStyle(color: CasaPalette.amber, fontSize: CasaTextSizes.caption),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SyncStamp extends StatelessWidget {
  const _SyncStamp({required this.at});

  final DateTime? at;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    if (at == null) return const SizedBox.shrink();
    return Center(
      child: Text(
        'Last synced ${_fmt(at!)}',
        style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
      ),
    );
  }
}

class _MessageState extends StatelessWidget {
  const _MessageState({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onRetry,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return ListView(
      children: <Widget>[
        SizedBox(height: MediaQuery.of(context).size.height * 0.2),
        Icon(icon, size: 44, color: colors.textSecondary),
        const SizedBox(height: CasaSpace.md),
        Center(child: Text(title, style: Theme.of(context).textTheme.titleLarge)),
        const SizedBox(height: CasaSpace.xs),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: CasaSpace.xxl),
          child: Text(
            subtitle,
            textAlign: TextAlign.center,
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
          ),
        ),
        const SizedBox(height: CasaSpace.lg),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: CasaSpace.xxl),
          child: CasaButton(label: 'Try again', variant: CasaButtonVariant.ghost, onPressed: onRetry),
        ),
      ],
    );
  }
}

String _stripHtml(String? html) {
  if (html == null) return '';
  return html.replaceAll(RegExp(r'<[^>]*>'), ' ').replaceAll(RegExp(r'\s+'), ' ').trim();
}
