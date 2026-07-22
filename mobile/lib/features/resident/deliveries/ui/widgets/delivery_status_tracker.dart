// DeliveryStatusTracker (Flutter parity of the web primitive, ADDENDUM_C C7,
// SYNTHESIS 2.3): the expected -> arrived -> in custody -> collected timeline as
// tier-1 glass. Reached steps rise in with a short stagger and the active step
// carries a jade (or amber, when priority/food) liveness pulse. Reduced motion
// collapses the step advance to a plain fade and stills the pulse. Per-step
// timestamps and the guard/resident who handled it come from the immutable
// delivery_events trail.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../design/design.dart';
import '../../delivery_models.dart';

/// One step's resolved event detail (from the delivery_events trail).
class DeliveryStep {
  const DeliveryStep({required this.stage, this.time, this.actor});

  final TrackerStage stage;
  final String? time;
  final String? actor;
}

class DeliveryStatusTracker extends ConsumerStatefulWidget {
  const DeliveryStatusTracker({
    required this.current,
    this.steps = const <DeliveryStep>[],
    this.priority = false,
    super.key,
  });

  /// The furthest lifecycle stage reached.
  final TrackerStage current;

  /// Optional per-stage timestamp + actor.
  final List<DeliveryStep> steps;

  /// Food / perishable priority: amber accent (C4), prioritized.
  final bool priority;

  @override
  ConsumerState<DeliveryStatusTracker> createState() => _DeliveryStatusTrackerState();
}

class _DeliveryStatusTrackerState extends ConsumerState<DeliveryStatusTracker>
    with TickerProviderStateMixin {
  late final AnimationController _entrance;
  late final AnimationController _pulse;

  @override
  void initState() {
    super.initState();
    _entrance = AnimationController(vsync: this, duration: CasaDurations.slow);
    _pulse = AnimationController(vsync: this, duration: CasaDurations.livenessLoop);
    WidgetsBinding.instance.addPostFrameCallback((_) => _sync());
  }

  void _sync() {
    if (!mounted) return;
    final bool reduce = ref.read(reduceMotionProvider);
    if (reduce) {
      _entrance.value = 1.0;
      _pulse.stop();
      _pulse.value = 0.0;
    } else {
      _entrance.forward(from: 0);
      _pulse.repeat();
    }
  }

  @override
  void dispose() {
    _entrance.dispose();
    _pulse.dispose();
    super.dispose();
  }

  DeliveryStep? _stepFor(TrackerStage stage) {
    for (final DeliveryStep s in widget.steps) {
      if (s.stage == stage) return s;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    // Re-sync the animations if reduce-motion flips while mounted.
    final bool reduce = ref.watch(reduceMotionProvider);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      if (reduce && _pulse.isAnimating) {
        _pulse.stop();
        _pulse.value = 0.0;
        _entrance.value = 1.0;
      } else if (!reduce && !_pulse.isAnimating) {
        _pulse.repeat();
      }
    });

    final CasaColors colors = CasaTheme.of(context).colors;
    final int currentIndex = kTrackerOrder.indexOf(widget.current);
    final Color accent = widget.priority ? CasaPalette.amber : CasaPalette.jade;

    return GlassPanel(
      tier: GlassTier.tier1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: <Widget>[
              Text('Delivery status', style: Theme.of(context).textTheme.titleMedium),
              if (widget.priority)
                const StatusChip(status: CasaStatus.caution, label: 'Priority: food', icon: Icons.local_fire_department),
            ],
          ),
          const SizedBox(height: CasaSpace.lg),
          for (int i = 0; i < kTrackerOrder.length; i++)
            _StepRow(
              stage: kTrackerOrder[i],
              index: i,
              total: kTrackerOrder.length,
              done: i < currentIndex,
              active: i == currentIndex,
              accent: accent,
              colors: colors,
              step: _stepFor(kTrackerOrder[i]),
              entrance: _entrance,
              pulse: _pulse,
              reduce: reduce,
            ),
        ],
      ),
    );
  }
}

class _StepRow extends StatelessWidget {
  const _StepRow({
    required this.stage,
    required this.index,
    required this.total,
    required this.done,
    required this.active,
    required this.accent,
    required this.colors,
    required this.step,
    required this.entrance,
    required this.pulse,
    required this.reduce,
  });

  final TrackerStage stage;
  final int index;
  final int total;
  final bool done;
  final bool active;
  final Color accent;
  final CasaColors colors;
  final DeliveryStep? step;
  final AnimationController entrance;
  final AnimationController pulse;
  final bool reduce;

  @override
  Widget build(BuildContext context) {
    final bool reached = done || active;
    final bool isLast = index == total - 1;

    Widget row = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        _Rail(
          done: done,
          active: active,
          accent: accent,
          colors: colors,
          isLast: isLast,
          pulse: pulse,
          reduce: reduce,
        ),
        const SizedBox(width: CasaSpace.md),
        Expanded(
          child: Padding(
            padding: EdgeInsets.only(bottom: isLast ? 0 : CasaSpace.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        trackerStageLabel(stage),
                        style: TextStyle(
                          color: reached ? colors.textPrimary : colors.textSecondary.withValues(alpha: 0.5),
                          fontWeight: reached ? FontWeight.w600 : FontWeight.w400,
                          fontSize: CasaTextSizes.body,
                        ),
                      ),
                    ),
                    if (step?.time != null)
                      Text(
                        step!.time!,
                        style: const TextStyle(
                          fontFamily: CasaFonts.mono,
                          fontSize: CasaTextSizes.caption,
                          color: CasaPalette.goldSoft,
                        ),
                      ),
                  ],
                ),
                if (step?.actor != null) ...<Widget>[
                  const SizedBox(height: 2),
                  Text(
                    'by ${step!.actor}',
                    style: TextStyle(color: colors.textSecondary, fontSize: CasaTextSizes.caption),
                  ),
                ],
              ],
            ),
          ),
        ),
      ],
    );

    // Staggered rise-in for reached steps; a plain fade under reduced motion.
    final double start = (index / (total + 1)).clamp(0.0, 1.0);
    final Animation<double> fade = CurvedAnimation(
      parent: entrance,
      curve: Interval(start, 1.0, curve: CasaCurves.easeEnter),
    );
    return AnimatedBuilder(
      animation: entrance,
      builder: (BuildContext context, Widget? child) {
        final double t = fade.value;
        return Opacity(
          opacity: reduce ? 1.0 : t,
          child: reduce
              ? child
              : Transform.translate(offset: Offset(0, (1 - t) * 6), child: child),
        );
      },
      child: row,
    );
  }
}

class _Rail extends StatelessWidget {
  const _Rail({
    required this.done,
    required this.active,
    required this.accent,
    required this.colors,
    required this.isLast,
    required this.pulse,
    required this.reduce,
  });

  final bool done;
  final bool active;
  final Color accent;
  final CasaColors colors;
  final bool isLast;
  final AnimationController pulse;
  final bool reduce;

  @override
  Widget build(BuildContext context) {
    const double dot = 22;
    return SizedBox(
      width: dot,
      child: Column(
        children: <Widget>[
          SizedBox(
            width: dot,
            height: dot,
            child: Stack(
              alignment: Alignment.center,
              children: <Widget>[
                if (active && !reduce)
                  AnimatedBuilder(
                    animation: pulse,
                    builder: (BuildContext context, _) {
                      final double t = pulse.value;
                      return Opacity(
                        opacity: (1 - t) * 0.5,
                        child: Container(
                          width: dot * (1 + t * 0.9),
                          height: dot * (1 + t * 0.9),
                          decoration: BoxDecoration(color: accent, shape: BoxShape.circle),
                        ),
                      );
                    },
                  ),
                Container(
                  width: dot,
                  height: dot,
                  decoration: BoxDecoration(
                    color: done || active ? accent : colors.fill1,
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: done || active ? accent : colors.hairline,
                      width: 1,
                    ),
                  ),
                  child: done
                      ? const Icon(Icons.check, size: 13, color: CasaPalette.ink)
                      : active
                          ? const Icon(Icons.circle, size: 8, color: CasaPalette.ink)
                          : null,
                ),
              ],
            ),
          ),
          if (!isLast)
            Container(
              width: 1.5,
              height: 34,
              margin: const EdgeInsets.symmetric(vertical: 2),
              color: done ? accent.withValues(alpha: 0.5) : colors.hairline,
            ),
        ],
      ),
    );
  }
}

/// Builds the per-stage [DeliveryStep] list from a delivery's event trail, taking
/// the latest event that maps to each tracker stage (deliveries.md events).
List<DeliveryStep> deliveryStepsFrom(Delivery delivery, String Function(DateTime?) formatTime) {
  final Map<TrackerStage, DeliveryStep> byStage = <TrackerStage, DeliveryStep>{};
  for (final DeliveryEvent e in delivery.events) {
    final TrackerStage? stage = e.stage;
    if (stage == null) continue;
    byStage[stage] = DeliveryStep(stage: stage, time: formatTime(e.at), actor: e.actorName);
  }
  // Fall back to the delivery's own timestamps when no event names the stage.
  byStage.putIfAbsent(
    TrackerStage.arrived,
    () => delivery.arrivedAt == null
        ? const DeliveryStep(stage: TrackerStage.arrived)
        : DeliveryStep(stage: TrackerStage.arrived, time: formatTime(delivery.arrivedAt)),
  );
  byStage.putIfAbsent(
    TrackerStage.collected,
    () => delivery.collectedAt == null
        ? const DeliveryStep(stage: TrackerStage.collected)
        : DeliveryStep(
            stage: TrackerStage.collected,
            time: formatTime(delivery.collectedAt),
            actor: delivery.proof?.receivedByName,
          ),
  );
  return byStage.values.toList();
}
