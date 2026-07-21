// ReactionBar + picker with the glow-bloom micro-animation (SYNTHESIS 1.5:
// reaction bloom is glow-based, never overshoot). A chip blooms a soft glow when
// its count or my-toggle changes; reduced motion collapses the bloom to a plain
// state change. The picker offers exactly the fixed v1 emoji set.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';
import '../../models/reactions.dart';

class ReactionBar extends StatelessWidget {
  const ReactionBar({
    required this.reactions,
    required this.onToggle,
    required this.onAdd,
    required this.reduceMotion,
    super.key,
  });

  final List<MessageReaction> reactions;
  final void Function(ReactionEmoji emoji) onToggle;
  final VoidCallback onAdd;
  final bool reduceMotion;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Wrap(
      spacing: CasaSpace.sm,
      runSpacing: CasaSpace.xs,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: <Widget>[
        for (final MessageReaction r in reactions)
          if (r.count > 0)
            _ReactionChip(
              reaction: r,
              reduceMotion: reduceMotion,
              onTap: () {
                final ReactionEmoji? e = ReactionEmoji.fromWire(r.emoji);
                if (e != null) onToggle(e);
              },
            ),
        _AddReactionButton(colors: colors, onTap: onAdd),
      ],
    );
  }
}

class _ReactionChip extends StatefulWidget {
  const _ReactionChip({required this.reaction, required this.onTap, required this.reduceMotion});

  final MessageReaction reaction;
  final VoidCallback onTap;
  final bool reduceMotion;

  @override
  State<_ReactionChip> createState() => _ReactionChipState();
}

class _ReactionChipState extends State<_ReactionChip> with SingleTickerProviderStateMixin {
  late final AnimationController _bloom = AnimationController(
    vsync: this,
    duration: CasaDurations.moderate,
  );

  @override
  void didUpdateWidget(_ReactionChip oldWidget) {
    super.didUpdateWidget(oldWidget);
    final bool changed = oldWidget.reaction.count != widget.reaction.count ||
        oldWidget.reaction.me != widget.reaction.me;
    if (changed && !widget.reduceMotion) {
      _bloom
        ..reset()
        ..forward();
    }
  }

  @override
  void dispose() {
    _bloom.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool mine = widget.reaction.me;
    final Color line = mine ? CasaPalette.jade.withValues(alpha: 0.55) : colors.hairline;
    final Color fill = mine ? CasaPalette.jade.withValues(alpha: 0.16) : colors.fill1;

    return GestureDetector(
      onTap: widget.onTap,
      child: AnimatedBuilder(
        animation: _bloom,
        builder: (BuildContext context, Widget? child) {
          // Glow ramp then fade (ease-glow), never a scale overshoot.
          final double t = CasaCurves.easeGlow.transform(_bloom.value);
          final double glow = (t < 0.5 ? t * 2 : (1 - t) * 2).clamp(0.0, 1.0);
          return DecoratedBox(
            decoration: BoxDecoration(
              color: fill,
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: line, width: 1),
              boxShadow: glow <= 0
                  ? const <BoxShadow>[]
                  : <BoxShadow>[
                      BoxShadow(
                        color: CasaPalette.jade.withValues(alpha: 0.45 * glow),
                        blurRadius: 12 * glow,
                        spreadRadius: 1.5 * glow,
                      ),
                    ],
            ),
            child: child,
          );
        },
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Text(widget.reaction.glyph, style: const TextStyle(fontSize: 14)),
              const SizedBox(width: 5),
              Text(
                '${widget.reaction.count}',
                style: TextStyle(
                  fontFamily: CasaFonts.mono,
                  fontSize: CasaTextSizes.caption,
                  fontWeight: FontWeight.w600,
                  color: mine ? CasaPalette.jade : colors.textSecondary,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AddReactionButton extends StatelessWidget {
  const _AddReactionButton({required this.colors, required this.onTap});

  final CasaColors colors;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: colors.fill1,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: colors.hairline, width: 1),
        ),
        child: Icon(Icons.add_reaction_outlined, size: 16, color: colors.textSecondary),
      ),
    );
  }
}

/// A small picker of the fixed v1 emoji set, shown from a bubble long-press.
class ReactionPicker extends StatelessWidget {
  const ReactionPicker({required this.onPick, super.key});

  final void Function(ReactionEmoji emoji) onPick;

  @override
  Widget build(BuildContext context) {
    return GlassPanel(
      tier: GlassTier.tier2,
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          for (final ReactionEmoji e in ReactionEmoji.values)
            InkWell(
              borderRadius: BorderRadius.circular(999),
              onTap: () => onPick(e),
              child: Padding(
                padding: const EdgeInsets.all(CasaSpace.sm),
                child: Text(e.glyph, style: const TextStyle(fontSize: 24)),
              ),
            ),
        ],
      ),
    );
  }
}
