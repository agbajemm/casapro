// ReplySwipe: swipe-to-reply, the one gesture-following spring allowed
// (SYNTHESIS 1.5). The child follows the drag; on release it settles back to
// zero with a CRITICALLY-DAMPED (bounce-zero) spring, never an overshoot. Under
// reduced motion the gesture follow and spring are suppressed (reply stays
// available from the long-press menu), collapsing the motion to nothing.
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/physics.dart';

import '../../../../design/design.dart';

class ReplySwipe extends StatefulWidget {
  const ReplySwipe({
    required this.child,
    required this.onReply,
    required this.reduceMotion,
    super.key,
  });

  final Widget child;
  final VoidCallback onReply;
  final bool reduceMotion;

  @override
  State<ReplySwipe> createState() => _ReplySwipeState();
}

class _ReplySwipeState extends State<ReplySwipe> with SingleTickerProviderStateMixin {
  static const double _threshold = 56;
  static const double _maxDrag = 88;

  late final AnimationController _c = AnimationController.unbounded(vsync: this, value: 0);

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  void _onUpdate(DragUpdateDetails d) {
    if (widget.reduceMotion) return;
    final double next = (_c.value + d.primaryDelta!).clamp(0.0, _maxDrag);
    _c.value = next;
  }

  void _onEnd(DragEndDetails d) {
    if (widget.reduceMotion) return;
    if (_c.value >= _threshold) {
      widget.onReply();
    }
    // Critically-damped settle to zero: damping = 2 * sqrt(mass * stiffness).
    const double mass = 1;
    const double stiffness = 500;
    final double damping = 2 * math.sqrt(mass * stiffness);
    _c.animateWith(SpringSimulation(
      SpringDescription(mass: mass, stiffness: stiffness, damping: damping),
      _c.value,
      0,
      d.primaryVelocity ?? 0,
    ));
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    if (widget.reduceMotion) {
      // No gesture follow under reduced motion; reply is offered via long-press.
      return widget.child;
    }
    return GestureDetector(
      onHorizontalDragUpdate: _onUpdate,
      onHorizontalDragEnd: _onEnd,
      behavior: HitTestBehavior.opaque,
      child: AnimatedBuilder(
        animation: _c,
        builder: (BuildContext context, Widget? child) {
          final double dx = _c.value.clamp(0.0, _maxDrag);
          final double reveal = (dx / _threshold).clamp(0.0, 1.0);
          return Stack(
            alignment: Alignment.centerLeft,
            children: <Widget>[
              Opacity(
                opacity: reveal,
                child: Padding(
                  padding: const EdgeInsets.only(left: CasaSpace.md),
                  child: Icon(Icons.reply, size: 18, color: colors.textSecondary),
                ),
              ),
              Transform.translate(offset: Offset(dx, 0), child: child),
            ],
          );
        },
        child: widget.child,
      ),
    );
  }
}
