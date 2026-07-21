// Skeleton loaders: low-contrast shimmer blocks, never a full-page spinner
// (SYNTHESIS 2.6 ban). Shimmer is stilled under reduce-motion.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../theme/casa_theme.dart';
import '../theme/motion_config.dart';
import '../tokens/colors.dart';
import '../tokens/motion.dart';

/// A single shimmering placeholder block.
class Skeleton extends ConsumerStatefulWidget {
  const Skeleton({
    this.width = double.infinity,
    this.height = 16,
    this.radius = 8,
    super.key,
  });

  final double width;
  final double height;
  final double radius;

  @override
  ConsumerState<Skeleton> createState() => _SkeletonState();
}

class _SkeletonState extends ConsumerState<Skeleton> with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(vsync: this, duration: const Duration(milliseconds: 1200))
      ..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool reduceMotion = ref.watch(reduceMotionProvider);
    final Color base = colors.fill1;
    final Color highlight = colors.mist;

    final BorderRadius radius = BorderRadius.circular(widget.radius);

    if (reduceMotion) {
      return DecoratedBox(
        decoration: BoxDecoration(color: base, borderRadius: radius),
        child: SizedBox(width: widget.width, height: widget.height),
      );
    }

    return AnimatedBuilder(
      animation: _controller,
      builder: (BuildContext context, _) {
        final double t = CasaCurves.easeStandard.transform(_controller.value);
        return DecoratedBox(
          decoration: BoxDecoration(
            borderRadius: radius,
            gradient: LinearGradient(
              begin: Alignment(-1 + 2 * t, 0),
              end: Alignment(1 + 2 * t, 0),
              colors: <Color>[base, highlight, base],
              stops: const <double>[0.3, 0.5, 0.7],
            ),
          ),
          child: SizedBox(width: widget.width, height: widget.height),
        );
      },
    );
  }
}

/// A stacked column of skeleton lines for list/detail placeholders.
class SkeletonLines extends StatelessWidget {
  const SkeletonLines({this.lines = 3, this.spacing = 12, super.key});

  final int lines;
  final double spacing;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        for (int i = 0; i < lines; i++) ...<Widget>[
          Skeleton(width: i.isEven ? double.infinity : 200, height: 14),
          if (i != lines - 1) SizedBox(height: spacing),
        ],
      ],
    );
  }
}
