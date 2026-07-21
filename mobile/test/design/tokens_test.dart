import 'package:casapro_app/design/design.dart';
import 'package:flutter/animation.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('Glass tier sigma mapping (sigma = CSS px / 2)', () {
    test('blur tiers are pinned at 6 / 10 / 12', () {
      expect(GlassTier.tier1.sigma, 6);
      expect(GlassTier.tier2.sigma, 10);
      expect(GlassTier.tier3.sigma, 12);
    });

    test('sigma is exactly half the CSS blur for every tier', () {
      for (final GlassTier tier in GlassTier.values) {
        expect(tier.sigma, tier.cssBlurPx / 2, reason: '${tier.name} sigma parity');
      }
    });

    test('no tier exceeds the 24px / sigma 12 ceiling', () {
      for (final GlassTier tier in GlassTier.values) {
        expect(tier.sigma, lessThanOrEqualTo(kCasaMaxSigma));
        expect(tier.cssBlurPx, lessThanOrEqualTo(kCasaMaxCssBlurPx));
      }
    });

    test('radii match the CSS token values', () {
      expect(GlassTier.tier1.radius, 16);
      expect(GlassTier.tier2.radius, 20);
      expect(GlassTier.tier3.radius, 24);
    });
  });

  group('Motion tokens', () {
    test('durations match SYNTHESIS 2.3', () {
      expect(CasaDurations.instant, const Duration(milliseconds: 80));
      expect(CasaDurations.fast, const Duration(milliseconds: 120));
      expect(CasaDurations.base, const Duration(milliseconds: 180));
      expect(CasaDurations.moderate, const Duration(milliseconds: 240));
      expect(CasaDurations.slow, const Duration(milliseconds: 320));
      expect(CasaDurations.signatureMin, const Duration(milliseconds: 480));
      expect(CasaDurations.signatureMax, const Duration(milliseconds: 720));
    });

    test('easing curves match the control points and none overshoot', () {
      expect(CasaCurves.easeEnter, const Cubic(0.05, 0.7, 0.1, 1.0));
      expect(CasaCurves.easeExit, const Cubic(0.3, 0.0, 0.8, 0.15));
      expect(CasaCurves.easeStandard, const Cubic(0.2, 0.0, 0.0, 1.0));
      expect(CasaCurves.easeGlow, const Cubic(0.4, 0.0, 0.2, 1.0));
      // No bounce: sampled values never exceed 1.0.
      for (final Cubic c in <Cubic>[
        CasaCurves.easeEnter,
        CasaCurves.easeExit,
        CasaCurves.easeStandard,
        CasaCurves.easeGlow,
      ]) {
        for (double t = 0; t <= 1.0; t += 0.05) {
          expect(c.transform(t), lessThanOrEqualTo(1.0001));
          expect(c.transform(t), greaterThanOrEqualTo(-0.0001));
        }
      }
    });
  });

  group('Palette parity with app.css', () {
    test('core palette hexes match the CSS token block', () {
      expect(CasaPalette.abyss.toARGB32(), 0xFF071E17);
      expect(CasaPalette.canopy.toARGB32(), 0xFF0A2E23);
      expect(CasaPalette.canopy2.toARGB32(), 0xFF12463A);
      expect(CasaPalette.gold.toARGB32(), 0xFFC9A961);
      expect(CasaPalette.goldSoft.toARGB32(), 0xFFE3CFA2);
      expect(CasaPalette.jade.toARGB32(), 0xFF2FBF8F);
      expect(CasaPalette.porcelain.toARGB32(), 0xFFF6F3EC);
      expect(CasaPalette.ink.toARGB32(), 0xFF10161A);
      expect(CasaPalette.amber.toARGB32(), 0xFFE0A458);
      expect(CasaPalette.coral.toARGB32(), 0xFFD96C5F);
    });
  });

  group('Accent-text policy', () {
    test('primary and secondary always resolve', () {
      expect(CasaAccentText.resolve(AccentTextRole.primary, CasaColors.dark), CasaColors.dark.textPrimary);
      expect(CasaAccentText.resolve(AccentTextRole.secondary, CasaColors.dark), CasaColors.dark.textSecondary);
    });

    test('gold emphasis is allowed at 20px+ bold', () {
      expect(
        CasaAccentText.resolve(AccentTextRole.goldEmphasis, CasaColors.dark, fontSize: 20, isBold: true),
        CasaPalette.gold,
      );
    });

    test('gold emphasis over a scrim is allowed at any size', () {
      expect(
        CasaAccentText.resolve(AccentTextRole.goldEmphasis, CasaColors.dark, fontSize: 12, overScrim: true),
        CasaPalette.gold,
      );
    });

    test('there is no coral text role (coral is never text on glass)', () {
      // The enum deliberately omits a coral member: this asserts the guard.
      expect(AccentTextRole.values.map((AccentTextRole r) => r.name), isNot(contains('coral')));
    });
  });
}
