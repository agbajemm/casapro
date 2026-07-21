// HoldToActivate: a press-and-hold affordance that fires only when held past a
// threshold. Used for the WiFi password reveal-on-hold (wifi.md 3.4) and the SOS
// held-to-fire button (access.md, SYNTHESIS 2.4). Releasing early cancels with no
// action. Under reduce motion the ring still fills (it is progress, not
// decoration) but without easing flourish.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../design/design.dart';

class HoldToActivate extends ConsumerStatefulWidget {
  const HoldToActivate({
    required this.label,
    required this.onActivate,
    this.holdDuration = CasaDurations.signature,
    this.ringColor = CasaPalette.jade,
    this.icon,
    this.enabled = true,
    super.key,
  });

  final String label;
  final VoidCallback onActivate;
  final Duration holdDuration;
  final Color ringColor;
  final IconData? icon;
  final bool enabled;

  @override
  ConsumerState<HoldToActivate> createState() => _HoldToActivateState();
}

class _HoldToActivateState extends ConsumerState<HoldToActivate>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  bool _fired = false;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(vsync: this, duration: widget.holdDuration)
      ..addStatusListener((AnimationStatus status) {
        if (status == AnimationStatus.completed && !_fired) {
          _fired = true;
          widget.onActivate();
        }
      });
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _start() {
    if (!widget.enabled) return;
    _fired = false;
    _controller.forward(from: 0);
  }

  void _cancel() {
    if (_controller.status != AnimationStatus.completed) {
      _controller.reverse();
    }
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return GestureDetector(
      onTapDown: (_) => _start(),
      onTapUp: (_) => _cancel(),
      onTapCancel: _cancel,
      child: AnimatedBuilder(
        animation: _controller,
        builder: (BuildContext context, Widget? child) {
          return Container(
            height: 56,
            decoration: BoxDecoration(
              color: colors.fill1,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: widget.ringColor.withValues(alpha: 0.5), width: 1),
            ),
            clipBehavior: Clip.antiAlias,
            child: Stack(
              alignment: Alignment.center,
              children: <Widget>[
                Align(
                  alignment: Alignment.centerLeft,
                  child: FractionallySizedBox(
                    widthFactor: _controller.value.clamp(0.0, 1.0),
                    child: ColoredBox(color: widget.ringColor.withValues(alpha: 0.28)),
                  ),
                ),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: <Widget>[
                    if (widget.icon != null) ...<Widget>[
                      Icon(widget.icon, size: 18, color: colors.textPrimary),
                      const SizedBox(width: CasaSpace.sm),
                    ],
                    Text(
                      widget.label,
                      style: TextStyle(
                        color: colors.textPrimary,
                        fontSize: CasaTextSizes.bodySmall,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
