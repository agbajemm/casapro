// BadgeCard at parity (badge.md, SYNTHESIS 1.2 and 2.4):
//   - one-shot gold sweep on open (its signature moment);
//   - slow low-amplitude liveness loop while displayed, ONLY when the badge is
//     active and fresh (BadgeFreshness.showLiveness). Never on a stale cached
//     badge: liveness must never imply freshness it cannot guarantee;
//   - color-flooded verdict (colour PLUS icon PLUS word), jade for ACTIVE;
//   - offline: the last cached badge with a "last valid as of" amber stamp.
//
// Brightness boost note (docs/qa/REQUESTS.md): raising the device screen
// brightness needs a platform plugin not in the F1 package set; the QR is
// painted on porcelain (maximally bright) as the interim, and the real
// brightness boost is deferred to that plugin. All motion is suppressed under
// reduce motion.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../api/models/badge.dart';
import '../../../../core/offline/badge_freshness.dart';
import '../../../../design/design.dart';
import '../../common/qr_view.dart';
import '../../common/state_views.dart';

class BadgeCard extends ConsumerStatefulWidget {
  const BadgeCard({
    required this.badge,
    this.fromCache = false,
    this.now,
    super.key,
  });

  final BadgeData badge;
  final bool fromCache;

  /// Injectable clock for deterministic freshness in tests.
  final DateTime? now;

  @override
  ConsumerState<BadgeCard> createState() => _BadgeCardState();
}

class _BadgeCardState extends ConsumerState<BadgeCard> with TickerProviderStateMixin {
  late final AnimationController _sweep;
  late final AnimationController _liveness;

  @override
  void initState() {
    super.initState();
    _sweep = AnimationController(vsync: this, duration: CasaDurations.signature);
    _liveness = AnimationController(vsync: this, duration: CasaDurations.livenessLoop);
    WidgetsBinding.instance.addPostFrameCallback((_) => _maybeAnimate());
  }

  void _maybeAnimate() {
    if (!mounted) return;
    final bool reduce = ref.read(reduceMotionProvider);
    final BadgeFreshness freshness = BadgeFreshness.of(widget.badge, now: widget.now);
    if (!reduce) {
      _sweep.forward(from: 0);
      if (freshness.showLiveness) {
        _liveness.repeat(reverse: true);
      }
    }
  }

  @override
  void dispose() {
    _sweep.dispose();
    _liveness.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final BadgeData badge = widget.badge;
    final BadgeFreshness freshness = BadgeFreshness.of(badge, now: widget.now);
    final bool reduce = ref.watch(reduceMotionProvider);
    final bool live = freshness.showLiveness && !reduce;

    final _Verdict verdict = _verdictFor(badge);

    return GlassPanel(
      tier: GlassTier.tier3,
      padding: const EdgeInsets.all(CasaSpace.xl),
      child: Stack(
        children: <Widget>[
          // Verdict colour flood behind the content (colour is never alone: the
          // chip and word below carry the same verdict).
          Positioned.fill(
            child: IgnorePointer(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(GlassTier.tier3.radius),
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: <Color>[
                      verdict.tint.withValues(alpha: 0.22),
                      verdict.tint.withValues(alpha: 0.04),
                    ],
                  ),
                ),
              ),
            ),
          ),
          if (live)
            Positioned.fill(
              key: const Key('badge-liveness'),
              child: IgnorePointer(child: _LivenessShimmer(_liveness)),
            ),
          Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: <Widget>[
              Row(
                children: <Widget>[
                  _Photo(badge.photoUrl, firstName: badge.firstName),
                  const SizedBox(width: CasaSpace.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(badge.name, style: Theme.of(context).textTheme.displaySmall),
                        const SizedBox(height: 2),
                        Text(
                          <String?>[badge.unit?.label, _titleCase(badge.role)]
                              .whereType<String>()
                              .join('  •  '),
                          style: TextStyle(
                            color: colors.textSecondary,
                            fontSize: CasaTextSizes.bodySmall,
                          ),
                        ),
                        if (badge.estate != null) ...<Widget>[
                          const SizedBox(height: 2),
                          Text(
                            badge.estate!.name,
                            style: TextStyle(
                              color: colors.textSecondary,
                              fontSize: CasaTextSizes.caption,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: CasaSpace.lg),
              StatusChip(status: verdict.status, label: verdict.word),
              const SizedBox(height: CasaSpace.lg),
              QrView(
                payload: badge.verifyUrl ?? badge.token,
                caption: 'Show this at the gate to verify your identity',
              ),
              const SizedBox(height: CasaSpace.md),
              _FreshnessLine(
                freshness: freshness,
                fromCache: widget.fromCache,
              ),
            ],
          ),
          // One-shot gold sweep on open, above the content, additive light.
          if (!reduce)
            Positioned.fill(
              child: IgnorePointer(child: _GoldSweep(_sweep)),
            ),
        ],
      ),
    );
  }

  _Verdict _verdictFor(BadgeData badge) {
    if (badge.isActive) {
      return const _Verdict(status: CasaStatus.positive, word: 'ACTIVE', tint: CasaPalette.jade);
    }
    if (badge.status.toUpperCase() == 'REVOKED') {
      return const _Verdict(status: CasaStatus.negative, word: 'REVOKED', tint: CasaPalette.coral);
    }
    return const _Verdict(status: CasaStatus.negative, word: 'INVALID', tint: CasaPalette.coral);
  }
}

class _Verdict {
  const _Verdict({required this.status, required this.word, required this.tint});
  final CasaStatus status;
  final String word;
  final Color tint;
}

class _FreshnessLine extends StatelessWidget {
  const _FreshnessLine({required this.freshness, required this.fromCache});

  final BadgeFreshness freshness;
  final bool fromCache;

  @override
  Widget build(BuildContext context) {
    final bool warn = freshness.isStale || fromCache;
    return SyncStamp(label: freshness.stampLabel(), warn: warn);
  }
}

class _Photo extends StatelessWidget {
  const _Photo(this.url, {required this.firstName});

  final String? url;
  final String firstName;

  @override
  Widget build(BuildContext context) {
    const double d = 64;
    final String initial = firstName.isNotEmpty ? firstName[0].toUpperCase() : '?';
    return ClipRRect(
      borderRadius: BorderRadius.circular(16),
      child: SizedBox(
        width: d,
        height: d,
        child: url == null
            ? ColoredBox(
                color: CasaPalette.canopy2,
                child: Center(
                  child: Text(
                    initial,
                    style: const TextStyle(
                      color: CasaPalette.goldSoft,
                      fontSize: 28,
                      fontFamily: CasaFonts.display,
                    ),
                  ),
                ),
              )
            : Image.network(
                url!,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const ColoredBox(color: CasaPalette.canopy2),
              ),
      ),
    );
  }
}

/// The one-shot gold specular sweep across the card on open.
class _GoldSweep extends AnimatedWidget {
  const _GoldSweep(this.controller) : super(listenable: controller);

  final AnimationController controller;

  @override
  Widget build(BuildContext context) {
    final double t = CasaCurves.easeGlow.transform(controller.value);
    if (t == 0 || t >= 1) return const SizedBox.shrink();
    return ShaderMask(
      shaderCallback: (Rect bounds) {
        return LinearGradient(
          begin: Alignment(-1 + 2 * t, -1),
          end: Alignment(-0.5 + 2 * t, 1),
          colors: const <Color>[
            Color(0x00C9A961),
            Color(0x66E3CFA2),
            Color(0x00C9A961),
          ],
          stops: const <double>[0.35, 0.5, 0.65],
        ).createShader(bounds);
      },
      blendMode: BlendMode.plus,
      child: const SizedBox.expand(child: ColoredBox(color: Colors.white)),
    );
  }
}

/// The slow low-amplitude liveness shimmer (anti-screenshot trust signal).
class _LivenessShimmer extends AnimatedWidget {
  const _LivenessShimmer(this.controller) : super(listenable: controller);

  final AnimationController controller;

  @override
  Widget build(BuildContext context) {
    final double t = controller.value;
    return Opacity(
      opacity: 0.10 + 0.06 * t,
      child: DecoratedBox(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(GlassTier.tier3.radius),
          gradient: LinearGradient(
            begin: Alignment(-1 + 2 * t, -1),
            end: Alignment(1, 1 - 2 * t),
            colors: const <Color>[
              Color(0x002FBF8F),
              Color(0x332FBF8F),
              Color(0x002FBF8F),
            ],
          ),
        ),
      ),
    );
  }
}

String _titleCase(String s) => s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
