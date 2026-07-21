// StatusChip: colour PLUS icon PLUS word, never colour alone (SYNTHESIS 2.5:
// verdicts are never colour alone). Coral appears only as border/icon/solid
// chip, never as text on glass, satisfying the accent-text policy.
import 'package:flutter/material.dart';

import '../tokens/colors.dart';
import '../tokens/typography.dart';
import '../theme/casa_theme.dart';

/// Semantic status a chip can carry. Each maps to a colour, an icon and a
/// default word so a chip can never be colour-only.
enum CasaStatus { positive, caution, negative, neutral, info }

class StatusChip extends StatelessWidget {
  const StatusChip({required this.status, required this.label, this.icon, super.key});

  final CasaStatus status;
  final String label;

  /// Optional override for the semantic icon.
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final _ChipSkin skin = _skinFor(status, colors);

    return DecoratedBox(
      decoration: BoxDecoration(
        color: skin.fill,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: skin.line, width: 1),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(icon ?? skin.icon, size: 14, color: skin.foreground),
            const SizedBox(width: 6),
            Text(
              label,
              style: TextStyle(
                fontFamily: CasaFonts.sans,
                fontSize: CasaTextSizes.caption,
                fontWeight: FontWeight.w600,
                color: skin.foreground,
                height: 1.0,
              ),
            ),
          ],
        ),
      ),
    );
  }

  _ChipSkin _skinFor(CasaStatus status, CasaColors colors) {
    switch (status) {
      case CasaStatus.positive:
        return _ChipSkin(
          fill: CasaPalette.jade.withValues(alpha: 0.16),
          line: CasaPalette.jade.withValues(alpha: 0.5),
          // Jade text is allowed here: bold caption over a jade-tinted chip fill
          // (over-scrim path of the accent-text policy).
          foreground: CasaPalette.jade,
          icon: Icons.check_circle_outline,
        );
      case CasaStatus.caution:
        return _ChipSkin(
          fill: CasaPalette.amber.withValues(alpha: 0.16),
          line: CasaPalette.amber.withValues(alpha: 0.5),
          foreground: CasaPalette.amber,
          icon: Icons.access_time,
        );
      case CasaStatus.negative:
        // Coral as chip fill + icon + word foreground on a solid tinted chip is
        // compliant (coral is banned only as text directly on glass).
        return _ChipSkin(
          fill: CasaPalette.coral.withValues(alpha: 0.18),
          line: CasaPalette.coral.withValues(alpha: 0.55),
          foreground: CasaPalette.coral,
          icon: Icons.cancel_outlined,
        );
      case CasaStatus.info:
        return _ChipSkin(
          fill: CasaPalette.gold.withValues(alpha: 0.14),
          line: CasaPalette.gold.withValues(alpha: 0.45),
          foreground: CasaPalette.goldSoft,
          icon: Icons.info_outline,
        );
      case CasaStatus.neutral:
        return _ChipSkin(
          fill: colors.fill1,
          line: colors.hairline,
          foreground: colors.textSecondary,
          icon: Icons.circle_outlined,
        );
    }
  }
}

class _ChipSkin {
  const _ChipSkin({required this.fill, required this.line, required this.foreground, required this.icon});

  final Color fill;
  final Color line;
  final Color foreground;
  final IconData icon;
}
