// Elevation / shadow tokens (app.css --cp-shadow-1..3). Each glass tier maps to
// one shadow recipe. CSS multi-layer shadows are approximated with matched
// Flutter [BoxShadow]s (blur radius = CSS blur, offset = CSS y).
import 'package:flutter/painting.dart';

import 'colors.dart';

/// Shadow recipes per tier. Values mirror app.css:
///   --cp-shadow-1: 0 2px 12px rgba(0,0,0,0.25)
///   --cp-shadow-2: 0 8px 32px rgba(0,0,0,0.35)
///   --cp-shadow-3: 0 16px 48px rgba(0,0,0,0.45), 0 4px 24px rgba(0,0,0,0.30)
abstract final class CasaShadows {
  const CasaShadows._();

  static List<BoxShadow> tier1(CasaColors c) => <BoxShadow>[
        BoxShadow(color: c.shadow1, blurRadius: 12, offset: const Offset(0, 2)),
      ];

  static List<BoxShadow> tier2(CasaColors c) => <BoxShadow>[
        BoxShadow(color: c.shadow2, blurRadius: 32, offset: const Offset(0, 8)),
      ];

  static List<BoxShadow> tier3(CasaColors c) => <BoxShadow>[
        BoxShadow(color: c.shadow3, blurRadius: 48, offset: const Offset(0, 16)),
        BoxShadow(color: c.shadow1, blurRadius: 24, offset: const Offset(0, 4)),
      ];

  /// Resolves the shadow list for a tier index (1, 2 or 3).
  static List<BoxShadow> forIndex(int index, CasaColors c) {
    switch (index) {
      case 1:
        return tier1(c);
      case 2:
        return tier2(c);
      case 3:
        return tier3(c);
      default:
        return const <BoxShadow>[];
    }
  }
}

/// Spacing scale (4px base grid).
abstract final class CasaSpace {
  const CasaSpace._();
  static const double xs = 4;
  static const double sm = 8;
  static const double md = 12;
  static const double lg = 16;
  static const double xl = 24;
  static const double xxl = 32;
  static const double xxxl = 48;
}
