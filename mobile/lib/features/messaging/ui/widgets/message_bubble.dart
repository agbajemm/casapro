// MessageBubble: the M14 bubble primitive, NON-BLURRED by design (SYNTHESIS
// 2.2: only the channel header and Composer blur; bubbles never do). Variants:
// sent, received, system. Renders the quoted reply snippet, structured mentions,
// the reaction bar, the edited/deleted/pinned markers, and the optimistic
// pending/failed states. A new bubble slides in 180ms (base); reduced motion
// collapses the slide to a plain fade.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';
import '../../models/message.dart';
import '../../models/reactions.dart';
import 'mention_text.dart';
import 'reaction_bar.dart';
import 'time_format.dart';

class MessageBubble extends StatefulWidget {
  const MessageBubble({
    required this.message,
    required this.isMine,
    required this.nameResolver,
    required this.reduceMotion,
    this.animateIn = false,
    this.onToggleReaction,
    this.onAddReaction,
    this.onLongPress,
    this.onRetry,
    super.key,
  });

  final Message message;
  final bool isMine;
  final String Function(int id) nameResolver;
  final bool reduceMotion;

  /// Play the 180ms enter once when this bubble first appears.
  final bool animateIn;

  final void Function(ReactionEmoji emoji)? onToggleReaction;
  final VoidCallback? onAddReaction;
  final VoidCallback? onLongPress;
  final VoidCallback? onRetry;

  @override
  State<MessageBubble> createState() => _MessageBubbleState();
}

class _MessageBubbleState extends State<MessageBubble> with SingleTickerProviderStateMixin {
  late final AnimationController _enter = AnimationController(vsync: this, duration: CasaDurations.base);

  @override
  void initState() {
    super.initState();
    if (widget.animateIn) {
      _enter.forward();
    } else {
      _enter.value = 1;
    }
  }

  @override
  void dispose() {
    _enter.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final Message m = widget.message;
    if (m.isSystem) return _system(context, m);

    Widget bubble = _bubble(context, m);

    if (widget.animateIn) {
      bubble = AnimatedBuilder(
        animation: _enter,
        builder: (BuildContext context, Widget? child) {
          final double t = CasaCurves.easeEnter.transform(_enter.value);
          // Reduced motion collapses the slide to a pure fade.
          final Offset offset = widget.reduceMotion ? Offset.zero : Offset(0, (1 - t) * 12);
          return Opacity(opacity: t, child: Transform.translate(offset: offset, child: child));
        },
        child: bubble,
      );
    }

    return bubble;
  }

  Widget _system(BuildContext context, Message m) {
    final CasaColors colors = CasaTheme.of(context).colors;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: CasaSpace.sm, horizontal: CasaSpace.lg),
      child: Center(
        child: Text(
          m.deleted ? 'message deleted' : m.body,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontFamily: CasaFonts.sans,
            fontSize: CasaTextSizes.caption,
            fontStyle: FontStyle.italic,
            color: colors.textSecondary,
          ),
        ),
      ),
    );
  }

  Widget _bubble(BuildContext context, Message m) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final bool mine = widget.isMine;

    // Non-blurred fill: a plain translucent surface, never a BackdropFilter.
    final Color fill = mine ? colors.fill3 : colors.fill1;
    final Color line = mine ? CasaPalette.goldSoft.withValues(alpha: 0.35) : colors.hairline;

    final TextStyle bodyStyle = TextStyle(
      fontFamily: CasaFonts.sans,
      fontSize: CasaTextSizes.bodySmall,
      color: colors.textPrimary,
      height: 1.35,
    );

    final Widget content = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        if (!mine) _senderLine(colors, m),
        if (m.replyTo != null) _replyQuote(colors, m),
        if (m.deleted)
          Text(
            'message deleted',
            style: bodyStyle.copyWith(fontStyle: FontStyle.italic, color: colors.textSecondary),
          )
        else
          MentionText(body: m.body, nameResolver: widget.nameResolver, baseStyle: bodyStyle),
        const SizedBox(height: 4),
        _metaLine(colors, m),
      ],
    );

    Widget card = GestureDetector(
      onLongPress: m.deleted ? null : widget.onLongPress,
      child: Container(
        constraints: const BoxConstraints(maxWidth: 320),
        padding: const EdgeInsets.symmetric(horizontal: CasaSpace.md, vertical: CasaSpace.sm),
        decoration: BoxDecoration(
          color: fill,
          borderRadius: BorderRadius.circular(GlassTier.tier1.radius),
          border: Border.all(color: line, width: 1),
        ),
        child: content,
      ),
    );

    return Padding(
      padding: EdgeInsets.only(
        top: CasaSpace.xs,
        bottom: CasaSpace.xs,
        left: mine ? CasaSpace.xxl : CasaSpace.lg,
        right: mine ? CasaSpace.lg : CasaSpace.xxl,
      ),
      child: Column(
        crossAxisAlignment: mine ? CrossAxisAlignment.end : CrossAxisAlignment.start,
        children: <Widget>[
          card,
          if (!m.deleted && (m.reactions.isNotEmpty || widget.onAddReaction != null))
            Padding(
              padding: const EdgeInsets.only(top: CasaSpace.xs),
              child: ReactionBar(
                reactions: m.reactions,
                reduceMotion: widget.reduceMotion,
                onToggle: (ReactionEmoji e) => widget.onToggleReaction?.call(e),
                onAdd: () => widget.onAddReaction?.call(),
              ),
            ),
        ],
      ),
    );
  }

  Widget _senderLine(CasaColors colors, Message m) {
    final String unit = m.sender.unit == null ? '' : '  ${m.sender.unit}';
    return Padding(
      padding: const EdgeInsets.only(bottom: 2),
      child: Text(
        '${m.sender.name}$unit',
        style: TextStyle(
          fontFamily: CasaFonts.sans,
          fontSize: CasaTextSizes.caption,
          fontWeight: FontWeight.w700,
          color: colors.textSecondary,
        ),
      ),
    );
  }

  Widget _replyQuote(CasaColors colors, Message m) {
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      padding: const EdgeInsets.symmetric(horizontal: CasaSpace.sm, vertical: CasaSpace.xs),
      decoration: BoxDecoration(
        color: colors.fillInset,
        borderRadius: BorderRadius.circular(10),
        border: Border(left: BorderSide(color: CasaPalette.goldSoft.withValues(alpha: 0.6), width: 3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Text(
            m.replyTo!.author,
            style: TextStyle(
              fontFamily: CasaFonts.sans,
              fontSize: CasaTextSizes.caption,
              fontWeight: FontWeight.w700,
              color: colors.textSecondary,
            ),
          ),
          Text(
            m.replyTo!.snippet,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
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

  Widget _metaLine(CasaColors colors, Message m) {
    final List<Widget> bits = <Widget>[];
    if (m.isPinned) {
      bits.add(Icon(Icons.push_pin, size: 11, color: colors.textSecondary));
      bits.add(const SizedBox(width: 4));
    }
    if (m.createdAt != null) {
      bits.add(Text(
        formatClock(m.createdAt!),
        style: TextStyle(fontFamily: CasaFonts.mono, fontSize: 11, color: colors.textSecondary),
      ));
    }
    if (m.isEdited && !m.deleted) {
      bits.add(const SizedBox(width: 6));
      bits.add(Text('edited', style: TextStyle(fontSize: 11, color: colors.textSecondary)));
    }
    if (m.isPending) {
      bits.add(const SizedBox(width: 6));
      bits.add(Icon(Icons.schedule, size: 12, color: colors.textSecondary));
    }
    if (m.isFailed) {
      bits.add(const SizedBox(width: 6));
      bits.add(Flexible(
        child: GestureDetector(
          onTap: widget.onRetry,
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              const Icon(Icons.error_outline, size: 12, color: CasaPalette.coral),
              const SizedBox(width: 3),
              Flexible(
                child: Text(
                  'Not sent. Tap to retry',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11, color: CasaPalette.coral),
                ),
              ),
            ],
          ),
        ),
      ));
    }
    return Row(mainAxisSize: MainAxisSize.min, children: bits);
  }
}
