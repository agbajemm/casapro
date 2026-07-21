// Tab frames F2 fills. F1 ships honest, on-token placeholders so the shell is
// navigable and the foundation is demonstrable. Home greets the resident and
// surfaces the task-first intent (SYNTHESIS 2.4); the rest name their frame.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/config/providers.dart';
import '../../design/design.dart';

class HomeFrame extends ConsumerWidget {
  const HomeFrame({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final String firstName = (ref.watch(authControllerProvider).user?.name ?? 'there').split(' ').first;
    return _FramePad(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text('Hello, $firstName', style: Theme.of(context).textTheme.displaySmall),
          const SizedBox(height: CasaSpace.xs),
          Text(
            'Your estate at a glance.',
            style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.bodySmall),
          ),
          const SizedBox(height: CasaSpace.xl),
          GlassPanel(
            tier: GlassTier.tier2,
            textHeavy: true,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text('Quick actions', style: TextStyle(color: colors.textPrimary, fontWeight: FontWeight.w600)),
                const SizedBox(height: CasaSpace.sm),
                Text(
                  'Pay, invite a guest, show your badge and report an issue arrive here in the next build.',
                  style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class PayFrame extends StatelessWidget {
  const PayFrame({super.key});

  @override
  Widget build(BuildContext context) => const _NamedFrame(title: 'Pay', icon: Icons.payments_outlined);
}

class BadgeFrame extends StatelessWidget {
  const BadgeFrame({super.key});

  @override
  Widget build(BuildContext context) => const _NamedFrame(title: 'My badge', icon: Icons.badge_outlined);
}

class MoreFrame extends StatelessWidget {
  const MoreFrame({super.key});

  @override
  Widget build(BuildContext context) => const _NamedFrame(title: 'More', icon: Icons.more_horiz);
}

class _NamedFrame extends StatelessWidget {
  const _NamedFrame({required this.title, required this.icon});

  final String title;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return _FramePad(
      child: Center(
        child: GlassPanel(
          tier: GlassTier.tier2,
          textHeavy: true,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Icon(icon, size: 32, color: CasaPalette.gold),
              const SizedBox(height: CasaSpace.md),
              Text(title, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: CasaSpace.xs),
              Text(
                'This frame is built in the next wave.',
                style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _FramePad extends StatelessWidget {
  const _FramePad({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(CasaSpace.lg),
      child: child,
    );
  }
}
