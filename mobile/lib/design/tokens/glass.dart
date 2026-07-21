// Glass tier tokens (SYNTHESIS 2.2, R1 Section 3, app.css glass block).
//
// Three tiers; elevation is bought with fill / border / shadow, not blur.
// Flutter parity is pinned: sigma = CSS px / 2, so the CSS blur values
// 12 / 20 / 24 px become sigma 6 / 10 / 12. These are baked into the enum below
// and are the ONLY blur values expressible from feature code (no raw sigma).
import 'dart:ui' show Radius;

/// The three glass tiers. Each carries its blur sigma, corner radius and a
/// shadow index into [CasaShadows]. The fill colour is resolved per-theme from
/// [CasaColors] (fill1/fill2/fill3) so tiers track light/dark automatically.
enum GlassTier {
  /// Inline surfaces: cards, tiles, rows, bubbles. CSS blur 12px -> sigma 6.
  /// Note: R1 bans blur on list items; use [GlassTier.tier1] for standalone
  /// cards, not for rows inside a scrolling list (pass `blurred: false`).
  tier1(cssBlurPx: 12, sigma: 6, radius: 16, shadowIndex: 1, hasSpecularRim: false),

  /// Floating surfaces: nav, toolbars, composer, popovers. CSS 20px -> sigma 10.
  tier2(cssBlurPx: 20, sigma: 10, radius: 20, shadowIndex: 2, hasSpecularRim: true),

  /// Modal surfaces: GlassModal, Sheet, badge card. CSS 24px -> sigma 12.
  /// 24px is the absolute blur ceiling (R1 Decision 2).
  tier3(cssBlurPx: 24, sigma: 12, radius: 24, shadowIndex: 3, hasSpecularRim: true);

  const GlassTier({
    required this.cssBlurPx,
    required this.sigma,
    required this.radius,
    required this.shadowIndex,
    required this.hasSpecularRim,
  });

  /// The source CSS blur value in px (documentation / parity assertion only).
  final double cssBlurPx;

  /// The Flutter blur sigma (CSS px / 2). Feed to ImageFilter.blur.
  final double sigma;

  /// Corner radius in logical px.
  final double radius;

  /// Which [CasaShadows] entry this tier uses (1, 2 or 3).
  final int shadowIndex;

  /// Whether this tier paints the inset top specular rim (tiers 2 and 3 only).
  final bool hasSpecularRim;

  /// The corner radius as a [Radius].
  Radius get borderRadius => Radius.circular(radius);
}

/// The panel radius token (app.css --radius-panel: 22px), used by full-bleed
/// content panels that are not one of the three glass tiers.
const double kCasaPanelRadius = 22.0;

/// The absolute blur ceiling in CSS px (R1 Decision 2). Any sigma above
/// [maxSigma] is a bug.
const double kCasaMaxCssBlurPx = 24.0;

/// The absolute sigma ceiling (kCasaMaxCssBlurPx / 2).
const double kCasaMaxSigma = 12.0;
