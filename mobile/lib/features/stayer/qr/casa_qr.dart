// CasaQr: renders a scannable QR for a payload on a light, high-contrast panel
// (dark modules on porcelain, a quiet-zone margin, crisp square modules). Scan
// contrast is a functional requirement (gate entry, WiFi join), so the QR always
// paints dark-on-light regardless of theme, inside a rounded porcelain card.
//
// Encoding is done once per payload and memoised, so a rebuild (streaming UI,
// theme change) does not re-run the encoder.
import 'package:flutter/material.dart';

import '../../../design/design.dart';
import 'qr_encoder.dart';

class CasaQr extends StatelessWidget {
  const CasaQr({
    required this.data,
    this.size = 200,
    this.semanticLabel,
    super.key,
  });

  /// The payload to encode (a verify URL / gate token or a `WIFI:` string).
  final String data;

  /// The side length of the rendered QR panel in logical pixels.
  final double size;

  final String? semanticLabel;

  @override
  Widget build(BuildContext context) {
    QrMatrix? matrix;
    try {
      matrix = _cacheKey == data ? _cached : (_cached = encodeQr(data));
      _cacheKey = data;
    } on QrCapacityError {
      matrix = null;
    }

    if (matrix == null) {
      // Honest fallback: the payload could not be encoded. Show the raw string so
      // the credential is never hidden behind a broken graphic.
      return _RawFallback(data: data, size: size);
    }

    return Semantics(
      label: semanticLabel ?? 'QR code',
      image: true,
      child: Container(
        width: size,
        height: size,
        padding: const EdgeInsets.all(CasaSpace.md),
        decoration: BoxDecoration(
          color: CasaPalette.porcelain,
          borderRadius: BorderRadius.circular(16),
        ),
        child: CustomPaint(
          painter: _QrPainter(matrix),
          size: Size.square(size - CasaSpace.md * 2),
        ),
      ),
    );
  }
}

// Module-level memo so a rebuild does not re-encode an unchanged payload.
String? _cacheKey;
QrMatrix? _cached;

class _QrPainter extends CustomPainter {
  const _QrPainter(this.matrix);

  final QrMatrix matrix;

  @override
  void paint(Canvas canvas, Size size) {
    final int count = matrix.size;
    final double cell = size.width / count;
    final Paint dark = Paint()..color = CasaPalette.ink;

    for (int row = 0; row < count; row++) {
      for (int col = 0; col < count; col++) {
        if (!matrix.isDark(row, col)) continue;
        // Overpaint by a hairline so anti-aliasing seams do not open gaps.
        canvas.drawRect(
          Rect.fromLTWH(col * cell, row * cell, cell + 0.5, cell + 0.5),
          dark,
        );
      }
    }
  }

  @override
  bool shouldRepaint(_QrPainter oldDelegate) => oldDelegate.matrix != matrix;
}

class _RawFallback extends StatelessWidget {
  const _RawFallback({required this.data, required this.size});

  final String data;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      padding: const EdgeInsets.all(CasaSpace.md),
      decoration: BoxDecoration(
        color: CasaPalette.porcelain,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Center(
        child: SelectableText(
          data,
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontFamily: CasaFonts.mono,
            fontSize: CasaTextSizes.caption,
            color: CasaPalette.ink,
          ),
        ),
      ),
    );
  }
}
