// Renders a message body with structured mentions highlighted. The wire body
// carries `@[id]` tokens (messaging.md: the client renders them against the
// returned mentions, never by parsing free text) plus a literal `@everyone`.
//
// Accent-text policy (F1): gold as text is gated to 20px+ bold or over a scrim,
// so a mention is emphasized with bold porcelain plus a gold underline (a line,
// not gold text on glass), which stays compliant at body size.
import 'package:flutter/material.dart';

import '../../../../design/design.dart';

class MentionText extends StatelessWidget {
  const MentionText({
    required this.body,
    required this.nameResolver,
    required this.baseStyle,
    super.key,
  });

  final String body;

  /// Resolves a mentioned user id to a display name. Unknown ids render as
  /// "@member" rather than leaking a raw id.
  final String Function(int id) nameResolver;
  final TextStyle baseStyle;

  static final RegExp _token = RegExp(r'@\[(\d+)\]|@everyone');

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final TextStyle mentionStyle = baseStyle.copyWith(
      color: colors.textPrimary,
      fontWeight: FontWeight.w700,
      decoration: TextDecoration.underline,
      decorationColor: CasaPalette.goldSoft,
    );

    final List<InlineSpan> spans = <InlineSpan>[];
    int last = 0;
    for (final RegExpMatch m in _token.allMatches(body)) {
      if (m.start > last) {
        spans.add(TextSpan(text: body.substring(last, m.start), style: baseStyle));
      }
      final String? idStr = m.group(1);
      if (idStr != null) {
        final int id = int.tryParse(idStr) ?? 0;
        spans.add(TextSpan(text: '@${nameResolver(id)}', style: mentionStyle));
      } else {
        spans.add(TextSpan(text: '@everyone', style: mentionStyle));
      }
      last = m.end;
    }
    if (last < body.length) {
      spans.add(TextSpan(text: body.substring(last), style: baseStyle));
    }
    if (spans.isEmpty) spans.add(TextSpan(text: body, style: baseStyle));

    return Text.rich(TextSpan(children: spans));
  }
}
