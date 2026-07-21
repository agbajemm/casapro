// The fixed v1 reaction set (messaging.md Section 2): exactly these six emoji.
// Any other value is a 422 server-side, so the client only ever offers these.
// The wire value is the server token; [glyph] is the rendered character.

/// The fixed v1 emoji set, in the order the reaction picker presents them.
enum ReactionEmoji {
  thumbsUp('thumbs_up', '\u{1F44D}'),
  heart('heart', '\u{2764}'),
  clap('clap', '\u{1F44F}'),
  laugh('laugh', '\u{1F602}'),
  sad('sad', '\u{1F622}'),
  fire('fire', '\u{1F525}');

  const ReactionEmoji(this.wire, this.glyph);

  /// The server token (e.g. `thumbs_up`).
  final String wire;

  /// The rendered emoji character.
  final String glyph;

  static ReactionEmoji? fromWire(String? wire) {
    for (final ReactionEmoji e in ReactionEmoji.values) {
      if (e.wire == wire) return e;
    }
    return null;
  }

  /// Renders a wire token to its glyph, or the raw token if it is unknown so a
  /// future server-added emoji still shows something rather than nothing.
  static String glyphFor(String wire) => fromWire(wire)?.glyph ?? wire;
}

/// A reaction bucket on a message: an emoji, its count, and whether the current
/// user is one of the reactors (drives the per-user toggle).
class MessageReaction {
  const MessageReaction({required this.emoji, required this.count, required this.me});

  /// The wire token (`thumbs_up` ...). Kept as the raw string so an unknown
  /// server emoji never crashes the parse.
  final String emoji;
  final int count;
  final bool me;

  String get glyph => ReactionEmoji.glyphFor(emoji);

  factory MessageReaction.fromJson(Map<String, dynamic> json) => MessageReaction(
        emoji: (json['emoji'] ?? '').toString(),
        count: (json['count'] as num?)?.toInt() ?? 0,
        me: json['me'] == true,
      );

  Map<String, dynamic> toJson() => <String, dynamic>{'emoji': emoji, 'count': count, 'me': me};

  MessageReaction copyWith({int? count, bool? me}) =>
      MessageReaction(emoji: emoji, count: count ?? this.count, me: me ?? this.me);
}
