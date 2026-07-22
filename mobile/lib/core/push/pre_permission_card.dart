// The pre-permission glass card (SYNTHESIS 2.4, ADDENDUM_B B5). Four beats:
//   1. the value (why alerts help),
//   2. a redaction-safe example (a real-looking notification with no codes,
//      balances, or private bodies, honoring B3),
//   3. honest frequency (quiet by default, quiet hours),
//   4. a gold "Turn on alerts" primary and a quiet "Maybe later".
//
// The native OS prompt fires only from the primary tap; "Maybe later" is
// respected and re-arms at the next meaningful event. The card never appears at
// first launch, and never when push is inactive (no config).
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../design/design.dart';
import 'push_controller.dart';
import 'push_providers.dart';

/// Hosts the app content and overlays the pre-permission card when the controller
/// arms it. Wrap the resident shell in this (done in app_router.dart). Also
/// initializes the push rail on first mount.
class PushScope extends ConsumerStatefulWidget {
  const PushScope({required this.child, super.key});

  final Widget child;

  @override
  ConsumerState<PushScope> createState() => _PushScopeState();
}

class _PushScopeState extends ConsumerState<PushScope> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(pushControllerProvider.notifier).initialize();
    });
  }

  @override
  Widget build(BuildContext context) {
    final bool armed = ref.watch(
      pushControllerProvider.select((PushState s) => s.isArmed),
    );
    final PushTrigger? trigger = ref.watch(
      pushControllerProvider.select((PushState s) => s.armedTrigger),
    );

    return Stack(
      children: <Widget>[
        widget.child,
        if (armed)
          Positioned.fill(
            child: PrePermissionCard(
              trigger: trigger ?? PushTrigger.firstLogin,
              onTurnOn: () => ref.read(pushControllerProvider.notifier).turnOnAlerts(),
              onMaybeLater: () => ref.read(pushControllerProvider.notifier).maybeLater(),
            ),
          ),
      ],
    );
  }
}

class PrePermissionCard extends ConsumerWidget {
  const PrePermissionCard({
    required this.trigger,
    required this.onTurnOn,
    required this.onMaybeLater,
    super.key,
  });

  final PushTrigger trigger;
  final VoidCallback onTurnOn;
  final VoidCallback onMaybeLater;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool reduceMotion = ref.watch(reduceMotionProvider);

    final Widget card = LayoutBuilder(
      builder: (BuildContext context, BoxConstraints constraints) => SingleChildScrollView(
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Center(
      child: Padding(
        padding: const EdgeInsets.all(CasaSpace.lg),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 420),
          child: GlassPanel(
            tier: GlassTier.tier3,
            textHeavy: true,
            padding: const EdgeInsets.all(CasaSpace.xl),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                // Beat 1: the value.
                Row(
                  children: <Widget>[
                    Icon(Icons.notifications_active_outlined, color: CasaPalette.gold, size: 28),
                    const SizedBox(width: CasaSpace.sm),
                    Expanded(
                      child: Text(
                        'Know the moment it matters',
                        style: TextStyle(
                          fontFamily: CasaFonts.display,
                          fontSize: CasaTextSizes.titleSmall,
                          fontWeight: FontWeight.w600,
                          color: colors.textPrimary,
                          height: 1.1,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: CasaSpace.md),
                Text(
                  'Turn on alerts to hear when a guest reaches the gate, a receipt '
                  'is ready, or someone mentions you.',
                  style: TextStyle(
                    fontFamily: CasaFonts.sans,
                    fontSize: CasaTextSizes.bodySmall,
                    color: colors.textPrimary,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: CasaSpace.lg),

                // Beat 2: a redaction-safe example (no codes, balances, or bodies).
                _ExampleNotification(colors: colors),
                const SizedBox(height: CasaSpace.lg),

                // Beat 3: honest frequency.
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Icon(Icons.nightlight_outlined, color: colors.textSecondary, size: 18),
                    const SizedBox(width: CasaSpace.sm),
                    Expanded(
                      child: Text(
                        'Only for things that need you. Quiet by default, with '
                        'overnight quiet hours you control.',
                        style: TextStyle(
                          fontFamily: CasaFonts.sans,
                          fontSize: CasaTextSizes.caption,
                          color: colors.textSecondary,
                          height: 1.4,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: CasaSpace.xl),

                // Beat 4: gold primary (the only path to the OS prompt) plus a
                // quiet secondary.
                CasaButton(
                  label: 'Turn on alerts',
                  onPressed: onTurnOn,
                ),
                const SizedBox(height: CasaSpace.sm),
                CasaButton(
                  label: 'Maybe later',
                  variant: CasaButtonVariant.ghost,
                  onPressed: onMaybeLater,
                ),
              ],
            ),
          ),
        ),
      ),
            ),
          ),
        ),
    );

    return Material(
      color: colors.scrimStrong.withValues(alpha: 0.72),
      child: SafeArea(
        child: reduceMotion
            ? card
            : TweenAnimationBuilder<double>(
                tween: Tween<double>(begin: 0, end: 1),
                duration: CasaDurations.moderate,
                curve: CasaCurves.easeEnter,
                builder: (BuildContext context, double t, Widget? child) => Opacity(
                  opacity: t,
                  child: Transform.translate(offset: Offset(0, (1 - t) * 16), child: child),
                ),
                child: card,
              ),
      ),
    );
  }
}

class _ExampleNotification extends StatelessWidget {
  const _ExampleNotification({required this.colors});

  final CasaColors colors;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(CasaSpace.md),
      decoration: BoxDecoration(
        color: colors.fill1,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colors.hairline),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 36,
            height: 36,
            decoration: const BoxDecoration(
              color: CasaPalette.gold,
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.meeting_room_outlined, color: CasaPalette.ink, size: 20),
          ),
          const SizedBox(width: CasaSpace.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  'Guest at the gate',
                  style: TextStyle(
                    fontFamily: CasaFonts.sans,
                    fontSize: CasaTextSizes.bodySmall,
                    fontWeight: FontWeight.w600,
                    color: colors.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  'Your guest has arrived. Tap to view.',
                  style: TextStyle(
                    fontFamily: CasaFonts.sans,
                    fontSize: CasaTextSizes.caption,
                    color: colors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          Text(
            'now',
            style: TextStyle(
              fontFamily: CasaFonts.sans,
              fontSize: CasaTextSizes.caption,
              color: colors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }
}
