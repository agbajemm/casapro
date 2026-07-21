// Task-first resident home (SYNTHESIS 2.4): a warm glass welcome (scrim on the
// text panel) and the five resident tasks as primary tiles: Pay, Invite guest,
// My badge, Report issue, WiFi. One tap each into a focused flow. Plain,
// sentence-case copy.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/config/providers.dart';
import '../../../core/router/routes.dart';
import '../../../design/design.dart';
import '../access/mint_code_screen.dart';
import '../tickets/create_ticket_screen.dart';
import '../wifi/wifi_screen.dart';

class ResidentHomeScreen extends ConsumerWidget {
  const ResidentHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String? fullName = ref.watch(authControllerProvider).user?.name;
    final String first = (fullName ?? 'there').split(' ').first;

    final List<_Task> tasks = <_Task>[
      _Task(
        icon: Icons.payments_outlined,
        title: 'Pay',
        subtitle: 'Invoices and balances',
        onTap: () => context.go(AppRoutes.pay),
      ),
      _Task(
        icon: Icons.qr_code_2,
        title: 'Invite a guest',
        subtitle: 'Mint a gate code',
        onTap: () => Navigator.of(context).push<void>(
          MaterialPageRoute<void>(builder: (_) => const MintCodeScreen()),
        ),
      ),
      _Task(
        icon: Icons.badge_outlined,
        title: 'My badge',
        subtitle: 'Show and verify',
        onTap: () => context.go(AppRoutes.badge),
      ),
      _Task(
        icon: Icons.build_circle_outlined,
        title: 'Report an issue',
        subtitle: 'Maintenance and repairs',
        onTap: () => Navigator.of(context).push<void>(
          MaterialPageRoute<void>(builder: (_) => const CreateTicketScreen()),
        ),
      ),
      _Task(
        icon: Icons.wifi,
        title: 'WiFi',
        subtitle: 'Networks and passwords',
        onTap: () => Navigator.of(context).push<void>(
          MaterialPageRoute<void>(builder: (_) => const WifiScreen()),
        ),
      ),
    ];

    return ListView(
      padding: const EdgeInsets.fromLTRB(CasaSpace.lg, CasaSpace.sm, CasaSpace.lg, CasaSpace.xl),
      children: <Widget>[
        GlassPanel(
          tier: GlassTier.tier2,
          textHeavy: true,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text('Hello, $first', style: Theme.of(context).textTheme.displaySmall),
              const SizedBox(height: CasaSpace.xs),
              Text(
                'What would you like to do today?',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
              ),
            ],
          ),
        ),
        const SizedBox(height: CasaSpace.xl),
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: CasaSpace.md,
          crossAxisSpacing: CasaSpace.md,
          childAspectRatio: 1.15,
          children: <Widget>[for (final _Task t in tasks) _TaskTile(task: t)],
        ),
      ],
    );
  }
}

class _Task {
  const _Task({required this.icon, required this.title, required this.subtitle, required this.onTap});

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
}

class _TaskTile extends StatelessWidget {
  const _TaskTile({required this.task});

  final _Task task;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GlassPanel(
      tier: GlassTier.tier1,
      onTap: task.onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: <Widget>[
          Container(
            width: 44,
            height: 44,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: CasaPalette.gold.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(task.icon, color: CasaPalette.goldSoft, size: 24),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(task.title, style: TextStyle(color: colors.textPrimary, fontSize: CasaTextSizes.titleSmall, fontWeight: FontWeight.w600)),
              const SizedBox(height: 2),
              Text(task.subtitle, style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption)),
            ],
          ),
        ],
      ),
    );
  }
}
