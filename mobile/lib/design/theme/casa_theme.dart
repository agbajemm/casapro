// CasaTheme: a [ThemeExtension] that carries the resolved token set for the
// active theme mode, plus [buildCasaTheme] which assembles a full [ThemeData]
// (dark default, light first-class, opaque gate scaffold).
//
// Widgets read tokens via `CasaTheme.of(context)`, never by importing a raw
// palette constant, so a screen cannot smuggle in an off-token colour.
import 'package:flutter/material.dart';

import '../tokens/colors.dart';
import '../tokens/typography.dart';

/// Token bundle exposed to the widget tree through [Theme].
@immutable
class CasaTheme extends ThemeExtension<CasaTheme> {
  const CasaTheme({required this.mode, required this.colors});

  final CasaThemeMode mode;
  final CasaColors colors;

  /// Reads the active token bundle. Falls back to the dark set if no extension
  /// is registered (defensive; every CasaPro theme registers one).
  static CasaTheme of(BuildContext context) {
    return Theme.of(context).extension<CasaTheme>() ??
        const CasaTheme(mode: CasaThemeMode.dark, colors: CasaColors.dark);
  }

  @override
  CasaTheme copyWith({CasaThemeMode? mode, CasaColors? colors}) =>
      CasaTheme(mode: mode ?? this.mode, colors: colors ?? this.colors);

  @override
  CasaTheme lerp(ThemeExtension<CasaTheme>? other, double t) {
    // Token themes are discrete; no cross-fade between palettes.
    return this;
  }
}

/// Builds a full [ThemeData] for [mode]. The ambient field is painted by the
/// [AmbientField] scaffold, so scaffolds here are transparent.
ThemeData buildCasaTheme(CasaThemeMode mode) {
  final CasaColors colors = switch (mode) {
    CasaThemeMode.dark => CasaColors.dark,
    CasaThemeMode.light => CasaColors.light,
    CasaThemeMode.gate => CasaColors.gate,
  };
  final Brightness brightness =
      colors.brightness == CasaBrightness.dark ? Brightness.dark : Brightness.light;

  final ColorScheme scheme = ColorScheme(
    brightness: brightness,
    primary: CasaPalette.gold,
    onPrimary: CasaPalette.ink,
    secondary: CasaPalette.jade,
    onSecondary: CasaPalette.ink,
    error: CasaPalette.coral,
    onError: CasaPalette.porcelain,
    surface: colors.surfaceSolid,
    onSurface: colors.textPrimary,
  );

  final TextTheme textTheme = buildCasaTextTheme(colors.textPrimary);

  return ThemeData(
    useMaterial3: true,
    brightness: brightness,
    colorScheme: scheme,
    scaffoldBackgroundColor: Colors.transparent,
    canvasColor: Colors.transparent,
    fontFamily: CasaFonts.sans,
    textTheme: textTheme,
    splashFactory: InkSparkle.splashFactory,
    extensions: <ThemeExtension<dynamic>>[
      CasaTheme(mode: mode, colors: colors),
    ],
  );
}
