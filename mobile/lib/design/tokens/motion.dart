// Motion tokens (SYNTHESIS 2.3, R2). Durations as Dart [Duration]s and easing
// as [Cubic] curves, verbatim from the ratified token table. No raw Duration or
// Curve is permitted in feature code; there are deliberately NO bounce curves.
import 'package:flutter/animation.dart';

/// Named animation durations. Values in milliseconds per SYNTHESIS 2.3.
abstract final class CasaDurations {
  const CasaDurations._();

  /// 80ms: micro state flips (checkbox, tap highlight).
  static const Duration instant = Duration(milliseconds: 80);

  /// 120ms: small property changes.
  static const Duration fast = Duration(milliseconds: 120);

  /// 180ms: the house default for enters/exits.
  static const Duration base = Duration(milliseconds: 180);

  /// 240ms: larger surface transitions.
  static const Duration moderate = Duration(milliseconds: 240);

  /// 320ms: sheets, page transitions.
  static const Duration slow = Duration(milliseconds: 320);

  /// Signature moments (payment confetti, gate-code mint, badge sweep): the
  /// 480 to 720ms band. [signatureMin] and [signatureMax] bound it; use
  /// [signature] as the representative value.
  static const Duration signatureMin = Duration(milliseconds: 480);
  static const Duration signature = Duration(milliseconds: 600);
  static const Duration signatureMax = Duration(milliseconds: 720);

  /// Ambient loops (drifting glows): the 8 to 16s band.
  static const Duration ambientMin = Duration(seconds: 8);
  static const Duration ambientMax = Duration(seconds: 16);

  /// Badge liveness shimmer loop period (SYNTHESIS 1.2: every 6 to 8s).
  static const Duration livenessLoop = Duration(seconds: 7);
}

/// Named easing curves. Cubic control points verbatim from SYNTHESIS 2.3.
/// No overshoot / bounce curve exists in this set by design.
abstract final class CasaCurves {
  const CasaCurves._();

  /// Enter: elements arriving. (0.05, 0.7, 0.1, 1.0)
  static const Cubic easeEnter = Cubic(0.05, 0.7, 0.1, 1.0);

  /// Exit: elements leaving. (0.3, 0, 0.8, 0.15)
  static const Cubic easeExit = Cubic(0.3, 0.0, 0.8, 0.15);

  /// Standard: neutral property change. (0.2, 0, 0, 1.0)
  static const Cubic easeStandard = Cubic(0.2, 0.0, 0.0, 1.0);

  /// Glow: specular / glow ramps (badge sweep, reaction bloom).
  /// (0.4, 0, 0.2, 1.0)
  static const Cubic easeGlow = Cubic(0.4, 0.0, 0.2, 1.0);
}
