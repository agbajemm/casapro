// CasaPro OS colour tokens: "Casa Verde and First Light".
//
// Ported verbatim from resources/css/app.css (the single source of colour).
// No raw hex is permitted in feature code: every colour a screen paints comes
// from here or from the theme extension that carries these values. B7 owns the
// web token source; this file mirrors it exactly for Flutter parity.
//
// Accent-text policy (SYNTHESIS 2.3 / F1): porcelain is primary text,
// gold-soft is secondary text; gold, jade and amber may be text only at large
// bold sizes or over a scrim; coral is NEVER text on glass (icon, border or
// solid chip only). The policy is encoded in [CasaAccentText] so misuse is not
// expressible from feature code.
import 'dart:ui' show Color;

/// The fixed brand palette. These constants match the `@theme` block in
/// resources/css/app.css one-to-one and never change with theme mode.
abstract final class CasaPalette {
  const CasaPalette._();

  // Casa Verde greens.
  static const Color abyss = Color(0xFF071E17); // --color-cp-abyss
  static const Color canopy = Color(0xFF0A2E23); // --color-cp-canopy
  static const Color canopy2 = Color(0xFF12463A); // --color-cp-canopy-2

  // First Light golds.
  static const Color gold = Color(0xFFC9A961); // --color-cp-gold
  static const Color goldSoft = Color(0xFFE3CFA2); // --color-cp-gold-soft

  // Status accents.
  static const Color jade = Color(0xFF2FBF8F); // --color-cp-jade (positive)
  static const Color amber = Color(0xFFE0A458); // --color-cp-amber (caution)
  static const Color coral = Color(0xFFD96C5F); // --color-cp-coral (destructive)

  // Neutrals.
  static const Color porcelain = Color(0xFFF6F3EC); // --color-cp-porcelain
  static const Color ink = Color(0xFF10161A); // --color-cp-ink

  // Solid surface fills (opaque contexts, gate theme, reduce-transparency swap).
  static const Color surfaceSolidDark = Color(0xFF0C3529); // --cp-surface-solid
  static const Color surfaceSolidLight = Color(0xFFFFFFFF);

  // Reduce-transparency glass swap fills (app.css @media block).
  static const Color glassSolidDark = Color(0xFF0E3A2D);
  static const Color glassSolidLight = Color(0xFFF4F6EF);

  // Gate theme surface (opaque canopy).
  static const Color gateSurface = canopy;

  // Focus ring.
  static const Color focus = gold;
}

/// Theme-dependent colours (fills, hairlines, scrims, shadows). Dark is the
/// default; [light] mirrors the `html.light` block in app.css. The active set
/// is carried on the [CasaTheme] extension so widgets read one object.
final class CasaColors {
  const CasaColors({
    required this.brightness,
    required this.ambientTop,
    required this.ambientMid,
    required this.ambientBottom,
    required this.textPrimary,
    required this.textSecondary,
    required this.mist,
    required this.hairline,
    required this.specular,
    required this.scrimStrong,
    required this.fill1,
    required this.fill2,
    required this.fill3,
    required this.fillInset,
    required this.glassSolid,
    required this.surfaceSolid,
    required this.shadow1,
    required this.shadow2,
    required this.shadow3,
  });

  /// Whether this set is the dark (default) palette.
  final CasaBrightness brightness;

  // Ambient field gradient stops (app.css .cp-ambient).
  final Color ambientTop;
  final Color ambientMid;
  final Color ambientBottom;

  // Text.
  final Color textPrimary; // porcelain (dark) / ink (light)
  final Color textSecondary; // gold-soft (dark) / muted ink (light)

  // Lines and translucency.
  final Color mist; // --cp-mist
  final Color hairline; // --cp-hairline
  final Color specular; // --cp-specular (top rim tiers 2/3)
  final Color scrimStrong; // --cp-scrim-strong (text scrim end stop)

  // Glass tier fills.
  final Color fill1; // --cp-fill-1
  final Color fill2; // --cp-fill-2
  final Color fill3; // --cp-fill-3
  final Color fillInset; // --cp-fill-inset (nested glass flat fill)

  // Opaque swaps.
  final Color glassSolid; // reduce-transparency glass swap
  final Color surfaceSolid; // --cp-surface-solid

  // Elevation shadows (single representative colour; see [CasaShadows]).
  final Color shadow1;
  final Color shadow2;
  final Color shadow3;

  /// Dark default set (app.css `:root`).
  static const CasaColors dark = CasaColors(
    brightness: CasaBrightness.dark,
    ambientTop: CasaPalette.abyss,
    ambientMid: CasaPalette.canopy,
    ambientBottom: CasaPalette.canopy2,
    textPrimary: CasaPalette.porcelain,
    textSecondary: CasaPalette.goldSoft,
    mist: Color(0x1AFFFFFF), // rgba(255,255,255,0.10)
    hairline: Color(0x26FFFFFF), // rgba(255,255,255,0.15)
    specular: Color(0x38FFFFFF), // rgba(255,255,255,0.22)
    scrimStrong: Color(0x40000000), // rgba(0,0,0,0.25)
    fill1: Color(0x14FFFFFF), // rgba(255,255,255,0.08)
    fill2: Color(0x1AFFFFFF), // rgba(255,255,255,0.10)
    fill3: Color(0x24FFFFFF), // rgba(255,255,255,0.14)
    fillInset: Color(0x0FFFFFFF), // rgba(255,255,255,0.06)
    glassSolid: CasaPalette.glassSolidDark,
    surfaceSolid: CasaPalette.surfaceSolidDark,
    shadow1: Color(0x40000000), // 0 2px 12px rgba(0,0,0,0.25)
    shadow2: Color(0x59000000), // 0 8px 32px rgba(0,0,0,0.35)
    shadow3: Color(0x73000000), // 0 16px 48px rgba(0,0,0,0.45)
  );

  /// Light first-class set (app.css `html.light` / `[data-theme='light']`).
  static const CasaColors light = CasaColors(
    brightness: CasaBrightness.light,
    // app.css light ambient gradient stops.
    ambientTop: Color(0xFFEEF0E6),
    ambientMid: Color(0xFFE9EDE2),
    ambientBottom: Color(0xFFE3E9DD),
    textPrimary: CasaPalette.ink,
    textSecondary: Color(0xCC10161A), // ink at ~80% for secondary
    mist: Color(0x14FFFFFF),
    hairline: Color(0x1F10161A), // rgba(16,22,26,0.12)
    specular: Color(0xA6FFFFFF), // rgba(255,255,255,0.65)
    scrimStrong: Color(0x0F10161A), // rgba(16,22,26,0.06)
    fill1: Color(0x8CFFFFFF), // rgba(255,255,255,0.55)
    fill2: Color(0x99FFFFFF), // rgba(255,255,255,0.60)
    fill3: Color(0xB8FFFFFF), // rgba(255,255,255,0.72)
    fillInset: Color(0x66FFFFFF), // rgba(255,255,255,0.40)
    glassSolid: CasaPalette.glassSolidLight,
    surfaceSolid: CasaPalette.surfaceSolidLight,
    shadow1: Color(0x1A000000),
    shadow2: Color(0x24000000),
    shadow3: Color(0x2E000000),
  );

  /// Gate station set: opaque canopy, kept for parity. Residents and stayers
  /// never see it, but the token layer carries it (F1 deliverable).
  static const CasaColors gate = CasaColors(
    brightness: CasaBrightness.dark,
    ambientTop: CasaPalette.abyss,
    ambientMid: CasaPalette.abyss,
    ambientBottom: CasaPalette.abyss,
    textPrimary: CasaPalette.porcelain,
    textSecondary: CasaPalette.goldSoft,
    mist: Color(0x24F6F3EC), // rgba(246,243,236,0.14)
    hairline: Color(0x29F6F3EC), // rgba(246,243,236,0.16)
    specular: Color(0x00000000), // no rim on gate
    scrimStrong: Color(0x40000000),
    fill1: CasaPalette.canopy,
    fill2: CasaPalette.canopy,
    fill3: CasaPalette.canopy,
    fillInset: CasaPalette.canopy,
    glassSolid: CasaPalette.canopy,
    surfaceSolid: CasaPalette.canopy,
    shadow1: Color(0x00000000),
    shadow2: Color(0x00000000),
    shadow3: Color(0x00000000),
  );
}

/// Which palette a [CasaColors] set represents.
enum CasaBrightness { dark, light }

/// The named theme modes the token layer carries.
enum CasaThemeMode {
  /// Dark, the resident/stayer default.
  dark,

  /// Light, first-class resident/stayer alternative.
  light,

  /// Opaque gate station scaffold. Not shown to residents or stayers, kept for
  /// design-system parity with the web token layer.
  gate,
}
