// Type tokens (SYNTHESIS 2.1). Fraunces display, Switzer body, Spline Sans Mono
// for codes and amounts. The same font binaries the web self-hosts (public/fonts)
// are bundled as Flutter assets for pixel parity; see mobile/lib/README.md for
// the pubspec asset registration this depends on (filed in docs/qa/REQUESTS.md).
//
// Resident surfaces default to an 18px comfortable body and never go below 16px.
import 'package:flutter/material.dart';

/// Font family names. These match the `family:` entries the pubspec registers
/// and the web `--font-*` stacks. If a binary is missing Flutter falls through
/// to the platform default, so the layer degrades gracefully.
abstract final class CasaFonts {
  const CasaFonts._();

  /// Fraunces (variable). Money totals, headlines, badge names, verdicts.
  static const String display = 'Fraunces';

  /// Switzer. Body and UI.
  static const String sans = 'Switzer';

  /// Spline Sans Mono. Codes, amounts, meter readings.
  static const String mono = 'Spline Sans Mono';
}

/// The resident text scale (SYNTHESIS 2.1). 18px comfortable default, floor 16.
abstract final class CasaTextSizes {
  const CasaTextSizes._();

  static const double bodyFloor = 16.0; // never below this on resident surfaces
  static const double body = 18.0; // comfortable resident default
  static const double bodySmall = 16.0;
  static const double caption = 14.0;

  static const double titleSmall = 20.0;
  static const double title = 24.0;
  static const double headline = 30.0;
  static const double display = 40.0;

  /// The in-app A / A+ / A++ resident text-scale multipliers (app.css
  /// html[data-text-scale]). A++ maps to 125%, A+ to 112.5%.
  static const double scaleA = 1.0;
  static const double scaleAPlus = 1.125;
  static const double scaleAPlusPlus = 1.25;
}

/// Builds the CasaPro [TextTheme]. [color] is the theme's primary text colour.
/// Display styles use Fraunces; body/UI use Switzer; callers switch to
/// [CasaFonts.mono] explicitly for codes and amounts (see AmountText).
TextTheme buildCasaTextTheme(Color color) {
  TextStyle display(double size, {FontWeight weight = FontWeight.w600}) =>
      TextStyle(fontFamily: CasaFonts.display, fontSize: size, fontWeight: weight, color: color, height: 1.1);
  TextStyle sans(double size, {FontWeight weight = FontWeight.w400, double height = 1.4}) =>
      TextStyle(fontFamily: CasaFonts.sans, fontSize: size, fontWeight: weight, color: color, height: height);

  return TextTheme(
    displayLarge: display(CasaTextSizes.display),
    displayMedium: display(CasaTextSizes.headline),
    displaySmall: display(CasaTextSizes.title),
    headlineMedium: display(CasaTextSizes.title, weight: FontWeight.w500),
    titleLarge: sans(CasaTextSizes.titleSmall, weight: FontWeight.w600),
    titleMedium: sans(CasaTextSizes.body, weight: FontWeight.w600),
    bodyLarge: sans(CasaTextSizes.body),
    bodyMedium: sans(CasaTextSizes.bodySmall),
    bodySmall: sans(CasaTextSizes.caption),
    labelLarge: sans(CasaTextSizes.bodySmall, weight: FontWeight.w600),
    labelMedium: sans(CasaTextSizes.caption, weight: FontWeight.w500),
  );
}
