// ConfettiOnce: the only confetti in the product, restricted to a confirmed
// payment success (SYNTHESIS 2.3, 2.6 ban). Plays exactly once on mount, in the
// signature 480 to 720ms band, then rests. Fully suppressed under reduce motion
// (nothing paints). Brand palette only (gold, jade, gold-soft, porcelain).
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';

class ConfettiOnce extends ConsumerStatefulWidget {
  const ConfettiOnce({this.count = 36, super.key});

  final int count;

  @override
  ConsumerState<ConfettiOnce> createState() => _ConfettiOnceState();
}

class _ConfettiOnceState extends ConsumerState<ConfettiOnce>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final List<_Particle> _particles;

  static const List<Color> _palette = <Color>[
    CasaPalette.gold,
    CasaPalette.goldSoft,
    CasaPalette.jade,
    CasaPalette.porcelain,
  ];

  @override
  void initState() {
    super.initState();
    final math.Random rng = math.Random(7);
    _particles = <_Particle>[
      for (int i = 0; i < widget.count; i++)
        _Particle(
          angle: rng.nextDouble() * math.pi * 2,
          speed: 0.4 + rng.nextDouble() * 0.6,
          color: _palette[rng.nextInt(_palette.length)],
          size: 5 + rng.nextDouble() * 5,
          spin: rng.nextDouble() * math.pi * 2,
        ),
    ];
    _controller = AnimationController(vsync: this, duration: CasaDurations.signatureMax);
    WidgetsBinding.instance.addPostFrameCallback((_) => _controller.forward());
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (ref.watch(reduceMotionProvider)) return const SizedBox.shrink();
    return IgnorePointer(
      child: AnimatedBuilder(
        animation: _controller,
        builder: (BuildContext context, _) {
          final double t = CasaCurves.easeGlow.transform(_controller.value);
          return CustomPaint(
            painter: _ConfettiPainter(_particles, t),
            size: Size.infinite,
          );
        },
      ),
    );
  }
}

class _Particle {
  const _Particle({
    required this.angle,
    required this.speed,
    required this.color,
    required this.size,
    required this.spin,
  });

  final double angle;
  final double speed;
  final Color color;
  final double size;
  final double spin;
}

class _ConfettiPainter extends CustomPainter {
  const _ConfettiPainter(this.particles, this.t);

  final List<_Particle> particles;
  final double t;

  @override
  void paint(Canvas canvas, Size size) {
    final Offset origin = Offset(size.width / 2, size.height * 0.35);
    final double reach = size.shortestSide * 0.8;
    for (final _Particle p in particles) {
      final double dist = reach * p.speed * t;
      final Offset pos = origin +
          Offset(math.cos(p.angle) * dist, math.sin(p.angle) * dist + 60 * t * t);
      final Paint paint = Paint()..color = p.color.withValues(alpha: (1 - t).clamp(0.0, 1.0));
      canvas.save();
      canvas.translate(pos.dx, pos.dy);
      canvas.rotate(p.spin + t * 6);
      canvas.drawRect(
        Rect.fromCenter(center: Offset.zero, width: p.size, height: p.size * 0.5),
        paint,
      );
      canvas.restore();
    }
  }

  @override
  bool shouldRepaint(_ConfettiPainter oldDelegate) => oldDelegate.t != t;
}
