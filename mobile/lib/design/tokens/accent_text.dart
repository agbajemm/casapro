// Accent-text policy, encoded so misuse is impossible (SYNTHESIS 2.3, F1).
//
// R1's measured contrast is law, not taste: gold and jade fail body AA over the
// bright gradient zone. The policy:
//   - porcelain is PRIMARY text,
//   - gold-soft is SECONDARY text,
//   - gold / jade / amber appear as text ONLY at 20px+ bold or over the scrim,
//   - coral is NEVER text on glass (icon, border, or solid chip only).
//
// Feature code never picks a text colour by hand. It asks for a role via
// [AccentTextRole] and receives a validated colour, or it uses [CasaAccentText]
// which refuses to construct a coral text colour at all.
import 'dart:ui' show Color;

import 'colors.dart';

/// Roles a text colour may take on glass. There is deliberately no `coral`
/// member: coral text on glass is not expressible.
enum AccentTextRole {
  /// Porcelain (dark) or ink (light). The default for all body copy.
  primary,

  /// Gold-soft. Captions, metadata, the quieter line in a pair.
  secondary,

  /// Gold. Permitted only at large bold sizes or over a scrim.
  goldEmphasis,

  /// Jade. Positive verdict text, permitted only large/bold or over a scrim.
  positiveEmphasis,

  /// Amber. Caution/stale text, permitted only large/bold or over a scrim.
  cautionEmphasis,
}

/// Resolves an [AccentTextRole] to a concrete colour and enforces the size gate
/// for the emphasis roles. Construction of a coral text colour is not possible.
abstract final class CasaAccentText {
  const CasaAccentText._();

  /// The minimum font size (logical px) at which gold/jade/amber may be used as
  /// text on glass, per the accent-text policy (20px, and bold).
  static const double emphasisMinSize = 20.0;

  /// The minimum weight index (FontWeight.w700) for emphasis accent text.
  static const int emphasisMinWeightIndex = 6; // FontWeight.w700

  /// Returns the text colour for [role]. For the emphasis roles the caller must
  /// pass [fontSize], [isBold] and/or [overScrim]; if neither the size+weight
  /// gate nor a scrim is satisfied the call throws in debug so the misuse is
  /// caught at build time, and falls back to the safe secondary colour in
  /// release so nothing renders invisibly.
  static Color resolve(
    AccentTextRole role,
    CasaColors colors, {
    double? fontSize,
    bool isBold = false,
    bool overScrim = false,
  }) {
    switch (role) {
      case AccentTextRole.primary:
        return colors.textPrimary;
      case AccentTextRole.secondary:
        return colors.textSecondary;
      case AccentTextRole.goldEmphasis:
        return _gated(CasaPalette.gold, colors, fontSize, isBold, overScrim);
      case AccentTextRole.positiveEmphasis:
        return _gated(CasaPalette.jade, colors, fontSize, isBold, overScrim);
      case AccentTextRole.cautionEmphasis:
        return _gated(CasaPalette.amber, colors, fontSize, isBold, overScrim);
    }
  }

  static Color _gated(
    Color accent,
    CasaColors colors,
    double? fontSize,
    bool isBold,
    bool overScrim,
  ) {
    final bool sizeOk = fontSize != null && fontSize >= emphasisMinSize && isBold;
    if (overScrim || sizeOk) {
      return accent;
    }
    assert(
      false,
      'Accent emphasis text requires fontSize >= $emphasisMinSize with bold '
      'weight, or overScrim: true. This colour fails AA as small body text on '
      'glass (SYNTHESIS 2.3).',
    );
    return colors.textSecondary;
  }
}
