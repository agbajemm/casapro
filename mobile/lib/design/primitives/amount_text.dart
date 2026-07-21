// AmountText: kobo-aware money rendering in Spline Sans Mono so money columns
// scan vertically (SYNTHESIS 2.1). Money is integer kobo everywhere
// (CONVENTIONS.md); this widget is the only sanctioned way to render an amount.
//
// No intl dependency in the F1 package set, so grouping is done by hand.
import 'package:flutter/material.dart';

import '../tokens/colors.dart';
import '../tokens/typography.dart';
import '../theme/casa_theme.dart';

/// Formats integer kobo into a Naira string. Pure function, unit-tested.
String formatKobo(int kobo, {bool symbol = true, bool decimals = true}) {
  final bool negative = kobo < 0;
  final int abs = negative ? -kobo : kobo;
  final int naira = abs ~/ 100;
  final int koboRemainder = abs % 100;

  final String grouped = _group(naira);
  final String body = decimals
      ? '$grouped.${koboRemainder.toString().padLeft(2, '0')}'
      : grouped;
  final String prefix = symbol ? '₦' : ''; // naira sign
  final String sign = negative ? '-' : '';
  return '$sign$prefix$body';
}

String _group(int value) {
  final String digits = value.toString();
  final StringBuffer out = StringBuffer();
  final int len = digits.length;
  for (int i = 0; i < len; i++) {
    if (i > 0 && (len - i) % 3 == 0) out.write(',');
    out.write(digits[i]);
  }
  return out.toString();
}

class AmountText extends StatelessWidget {
  const AmountText(
    this.kobo, {
    this.symbol = true,
    this.decimals = true,
    this.size = CasaTextSizes.body,
    this.weight = FontWeight.w500,
    this.color,
    this.emphasizeNegative = true,
    super.key,
  });

  /// Integer kobo (may be negative for arrears/deductions).
  final int kobo;
  final bool symbol;
  final bool decimals;
  final double size;
  final FontWeight weight;

  /// Override colour. When null, primary text; negative amounts render coral
  /// (as text colour on a solid amount, not on glass) when [emphasizeNegative].
  final Color? color;
  final bool emphasizeNegative;

  @override
  Widget build(BuildContext context) {
    final CasaColors colors = CasaTheme.of(context).colors;
    final Color resolved = color ??
        (emphasizeNegative && kobo < 0 ? CasaPalette.coral : colors.textPrimary);
    return Text(
      formatKobo(kobo, symbol: symbol, decimals: decimals),
      style: TextStyle(
        fontFamily: CasaFonts.mono,
        fontSize: size,
        fontWeight: weight,
        color: resolved,
        fontFeatures: const <FontFeature>[FontFeature.tabularFigures()],
        height: 1.1,
      ),
    );
  }
}
