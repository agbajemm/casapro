// QR encoder structural + capacity tests. We cannot scan in a unit test, so we
// assert the invariants a decoder relies on: correct module count per version,
// the three finder patterns, the timing patterns, the always-dark module, and
// deterministic output. These pin the algorithm so a regression is caught.
import 'package:casapro_app/features/stayer/qr/qr_encoder.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('encodeQr', () {
    test('picks version 1 (size 21) for a short payload', () {
      final QrMatrix m = encodeQr('HELLO');
      expect(m.size, 21);
    });

    test('grows to the next version when the payload does not fit', () {
      // v1-L byte capacity is 17; 18 bytes must spill to v2 (size 25).
      final QrMatrix m = encodeQr('A' * 18);
      expect(m.size, 25);
    });

    test('encodes a full WIFI join string without throwing', () {
      final QrMatrix m = encodeQr('WIFI:T:WPA;S:Marina-Guest;P:coral-canopy-19;;');
      expect(m.size, greaterThanOrEqualTo(21));
    });

    test('throws QrCapacityError past the v5-L limit', () {
      expect(() => encodeQr('X' * 200), throwsA(isA<QrCapacityError>()));
    });

    test('is deterministic for the same payload', () {
      final QrMatrix a = encodeQr('casapro://stay/5501');
      final QrMatrix b = encodeQr('casapro://stay/5501');
      expect(a.size, b.size);
      for (int r = 0; r < a.size; r++) {
        for (int c = 0; c < a.size; c++) {
          expect(a.isDark(r, c), b.isDark(r, c), reason: 'mismatch at $r,$c');
        }
      }
    });

    test('draws the three finder patterns', () {
      final QrMatrix m = encodeQr('HELLO');
      for (final List<int> origin in <List<int>>[
        <int>[0, 0],
        <int>[0, m.size - 7],
        <int>[m.size - 7, 0],
      ]) {
        final int r0 = origin[0];
        final int c0 = origin[1];
        // Outer ring dark, inner ring white, 3x3 centre dark.
        expect(m.isDark(r0, c0), isTrue);
        expect(m.isDark(r0, c0 + 6), isTrue);
        expect(m.isDark(r0 + 6, c0), isTrue);
        expect(m.isDark(r0 + 1, c0 + 1), isFalse);
        expect(m.isDark(r0 + 3, c0 + 3), isTrue);
      }
    });

    test('draws the timing patterns and the always-dark module', () {
      final QrMatrix m = encodeQr('HELLO');
      // Horizontal timing on row 6 alternates; col 8 (not a format module here)
      // is even -> dark.
      expect(m.isDark(6, 8), isTrue);
      expect(m.isDark(6, 9), isFalse);
      // The always-dark module at (size-8, 8).
      expect(m.isDark(m.size - 8, 8), isTrue);
    });
  });
}
