// QrView: renders a scannable-style code block for a payload (badge token,
// access-code qr_token, WIFI: string, amenity check-in token).
//
// STAND-IN NOTE (docs/qa/REQUESTS.md): the F1 package set has no QR encoder
// (`qr_flutter` is not in the orchestrator-owned pubspec), so this paints a
// deterministic module matrix derived from the payload rather than a spec-valid
// QR. It is visually a QR placeholder; when `qr_flutter` is registered only this
// one widget changes (swap [_QrMatrixPainter] for QrImageView). The human-
// readable code is always shown alongside by callers so the gate flow never
// depends on a scan. Kept inside owned paths so nothing else is blocked.
import 'package:flutter/material.dart';

import '../../../design/design.dart';

class QrView extends StatelessWidget {
  const QrView({required this.payload, this.size = 220, this.caption, super.key});

  final String payload;
  final double size;
  final String? caption;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Container(
          width: size,
          height: size,
          padding: const EdgeInsets.all(CasaSpace.md),
          decoration: BoxDecoration(
            color: CasaPalette.porcelain,
            borderRadius: BorderRadius.circular(16),
          ),
          child: CustomPaint(
            painter: _QrMatrixPainter(payload),
            size: Size.square(size),
          ),
        ),
        if (caption != null) ...<Widget>[
          const SizedBox(height: CasaSpace.sm),
          Text(
            caption!,
            textAlign: TextAlign.center,
            style: TextStyle(
              color: CasaTheme.of(context).colors.textSecondary,
              fontSize: CasaTextSizes.caption,
            ),
          ),
        ],
      ],
    );
  }
}

/// Paints a deterministic module grid from the payload bytes with the three
/// QR finder patterns, so it reads unmistakably as a code block. Not a
/// spec-valid QR (see file header); replaced when the encoder package lands.
class _QrMatrixPainter extends CustomPainter {
  _QrMatrixPainter(this.payload);

  final String payload;
  static const int _modules = 25;

  @override
  void paint(Canvas canvas, Size size) {
    final Paint dark = Paint()..color = CasaPalette.ink;
    final double cell = size.width / _modules;
    final List<int> bits = _bits(payload, _modules * _modules);

    for (int y = 0; y < _modules; y++) {
      for (int x = 0; x < _modules; x++) {
        if (_inFinder(x, y)) continue;
        if (bits[y * _modules + x] == 1) {
          canvas.drawRect(
            Rect.fromLTWH(x * cell, y * cell, cell, cell),
            dark,
          );
        }
      }
    }
    _finder(canvas, dark, cell, 0, 0);
    _finder(canvas, dark, cell, _modules - 7, 0);
    _finder(canvas, dark, cell, 0, _modules - 7);
  }

  bool _inFinder(int x, int y) {
    bool within(int ox, int oy) => x >= ox && x < ox + 7 && y >= oy && y < oy + 7;
    return within(0, 0) || within(_modules - 7, 0) || within(0, _modules - 7);
  }

  void _finder(Canvas canvas, Paint dark, double cell, int ox, int oy) {
    void square(int gx, int gy, int span) {
      canvas.drawRect(Rect.fromLTWH(gx * cell, gy * cell, span * cell, span * cell), dark);
    }

    final Paint light = Paint()..color = CasaPalette.porcelain;
    square(ox, oy, 7);
    canvas.drawRect(
      Rect.fromLTWH((ox + 1) * cell, (oy + 1) * cell, 5 * cell, 5 * cell),
      light,
    );
    canvas.drawRect(
      Rect.fromLTWH((ox + 2) * cell, (oy + 2) * cell, 3 * cell, 3 * cell),
      dark,
    );
  }

  /// A cheap, stable pseudo-random bit stream seeded by the payload so the same
  /// code always renders the same matrix.
  List<int> _bits(String seed, int count) {
    int h = 2166136261;
    for (final int c in seed.codeUnits) {
      h = (h ^ c) * 16777619;
      h &= 0x7fffffff;
    }
    final List<int> out = List<int>.filled(count, 0);
    for (int i = 0; i < count; i++) {
      h = (h * 1103515245 + 12345) & 0x7fffffff;
      out[i] = (h >> 16) & 1;
    }
    return out;
  }

  @override
  bool shouldRepaint(_QrMatrixPainter oldDelegate) => oldDelegate.payload != payload;
}
