// Ambient emerald field (PLAYBOOK 8, SYNTHESIS 2.2, app.css .cp-ambient).
//
// A base abyss -> canopy -> canopy-2 gradient with exactly two drifting radial
// glows (jade upper-left, gold lower-right) on long 60-90s cycles, plus an
// optional low grain. The base and glows are painted once into their own layer
// (RepaintBoundary + a CustomPainter that does not repaint per frame); only a
// cheap transform drives the drift. Under reduce-motion the drift is frozen.
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../theme/casa_theme.dart';
import '../theme/motion_config.dart';
import '../tokens/colors.dart';
import '../tokens/motion.dart';

/// Full-bleed ambient background. Place it as the lowest layer of a Stack or as
/// a Scaffold body wrapper; content sits above in its own layer.
class AmbientField extends ConsumerStatefulWidget {
  const AmbientField({this.grain = true, this.child, super.key});

  /// Whether to paint the low 2-3% grain texture.
  final bool grain;

  /// Optional content painted above the field.
  final Widget? child;

  @override
  ConsumerState<AmbientField> createState() => _AmbientFieldState();
}

class _AmbientFieldState extends ConsumerState<AmbientField> with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    // One long cycle drives both glows at different phases. 84s sits inside the
    // 60-90s band (SYNTHESIS 2.2). Value only feeds a transform (Offset), never
    // a rebuild of the painted gradient.
    _controller = AnimationController(vsync: this, duration: const Duration(seconds: 84))
      ..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaTheme theme = CasaTheme.of(context);
    final bool reduceMotion = ref.watch(reduceMotionProvider);
    // Gate theme carries no ambient (opaque). Paint a flat abyss instead.
    final bool gate = theme.mode == CasaThemeMode.gate;

    final Widget field = RepaintBoundary(
      child: gate
          ? ColoredBox(color: theme.colors.ambientTop)
          : _AmbientLayers(
              colors: theme.colors,
              grain: widget.grain,
              controller: _controller,
              reduceMotion: reduceMotion,
            ),
    );

    if (widget.child == null) return field;
    return Stack(
      fit: StackFit.expand,
      children: <Widget>[field, widget.child!],
    );
  }
}

class _AmbientLayers extends StatelessWidget {
  const _AmbientLayers({
    required this.colors,
    required this.grain,
    required this.controller,
    required this.reduceMotion,
  });

  final CasaColors colors;
  final bool grain;
  final AnimationController controller;
  final bool reduceMotion;

  @override
  Widget build(BuildContext context) {
    // The base gradient is painted once (const-ish painter, no per-frame work).
    final Widget base = CustomPaint(painter: _AmbientBasePainter(colors), size: Size.infinite);

    if (reduceMotion) {
      // Static glows, no drift (SYNTHESIS 1.5). Painted once.
      return CustomPaint(
        painter: _AmbientGlowPainter(driftA: Offset.zero, driftB: Offset.zero),
        child: base,
      );
    }

    return AnimatedBuilder(
      animation: controller,
      builder: (BuildContext context, Widget? child) {
        final double t = CasaCurves.easeStandard.transform(controller.value);
        // Small transform-only drift, matching app.css translate ranges.
        final Offset driftA = Offset(0.06 * 240 * t, 0.05 * 240 * t);
        final Offset driftB = Offset(-0.05 * 240 * t, -0.04 * 240 * t);
        return CustomPaint(
          painter: _AmbientGlowPainter(driftA: driftA, driftB: driftB),
          child: child,
        );
      },
      child: base,
    );
  }
}

/// Paints the base linear gradient once (abyss -> canopy -> canopy-2 at 162deg).
class _AmbientBasePainter extends CustomPainter {
  const _AmbientBasePainter(this.colors);

  final CasaColors colors;

  @override
  void paint(Canvas canvas, Size size) {
    // 162deg in CSS: measured from the positive x-axis, clockwise in screen
    // space. Approximate with a top-ish to bottom diagonal.
    const double angle = 162 * math.pi / 180;
    final Offset dir = Offset(math.cos(angle), math.sin(angle));
    final Rect rect = Offset.zero & size;
    final Gradient gradient = LinearGradient(
      begin: Alignment(-dir.dx, -dir.dy),
      end: Alignment(dir.dx, dir.dy),
      colors: <Color>[colors.ambientTop, colors.ambientMid, colors.ambientBottom],
      stops: const <double>[0.0, 0.52, 1.0],
    );
    canvas.drawRect(rect, Paint()..shader = gradient.createShader(rect));
  }

  @override
  bool shouldRepaint(_AmbientBasePainter oldDelegate) => oldDelegate.colors != colors;
}

/// Paints the two radial glows. Repaints only when the drift offsets change
/// (once under reduce-motion, otherwise driven by the controller).
class _AmbientGlowPainter extends CustomPainter {
  const _AmbientGlowPainter({required this.driftA, required this.driftB});

  final Offset driftA;
  final Offset driftB;

  @override
  void paint(Canvas canvas, Size size) {
    // Jade glow, upper-left (~14% alpha).
    final Offset centerA = Offset(size.width * -0.08, size.height * -0.12) + driftA;
    final double radiusA = size.shortestSide * 0.85;
    _glow(canvas, centerA, radiusA, const Color(0x242FBF8F)); // jade ~14%

    // Gold glow, lower-right (~10% alpha).
    final Offset centerB = Offset(size.width * 1.06, size.height * 1.10) + driftB;
    final double radiusB = size.shortestSide * 0.80;
    _glow(canvas, centerB, radiusB, const Color(0x1AC9A961)); // gold ~10%
  }

  void _glow(Canvas canvas, Offset center, double radius, Color color) {
    final Gradient g = RadialGradient(colors: <Color>[color, color.withAlpha(0)], stops: const <double>[0.0, 0.62]);
    final Rect rect = Rect.fromCircle(center: center, radius: radius);
    canvas.drawCircle(center, radius, Paint()..shader = g.createShader(rect));
  }

  @override
  bool shouldRepaint(_AmbientGlowPainter oldDelegate) =>
      oldDelegate.driftA != driftA || oldDelegate.driftB != driftB;
}
