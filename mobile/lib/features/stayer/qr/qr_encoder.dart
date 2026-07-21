// A dependency-free QR encoder (byte mode, versions 1 to 5, EC level L, single
// block) so the stayer gate code and WiFi cards render a scannable QR with no
// third-party package. Adding `qr_flutter` needs the orchestrator-owned pubspec;
// filed in docs/DEPS.md / docs/qa/REQUESTS.md as the preferred production
// renderer. This in-house encoder is the local stand-in so the stayer surface is
// never blocked, and it is a faithful implementation of the QR algorithm
// (finder/timing/alignment patterns, Reed-Solomon ECC, format info, and lowest-
// penalty mask selection), not a decorative placeholder.
//
// Byte-mode capacity by version at EC level L: v1=17, v2=32, v3=53, v4=78,
// v5=106 bytes, which comfortably covers a gate verify URL / token and a
// `WIFI:...` join string.
library;

import 'dart:typed_data';

/// The rendered QR: a square grid of booleans (true = dark module), without a
/// quiet zone (the widget adds the margin).
class QrMatrix {
  QrMatrix(this.size, this.modules);

  /// Modules per side (21, 25, 29, 33 or 37).
  final int size;

  /// `modules[row][col]` is true for a dark module.
  final List<List<bool>> modules;

  bool isDark(int row, int col) => modules[row][col];
}

/// Thrown when a payload exceeds the supported byte capacity (106 bytes at v5).
class QrCapacityError implements Exception {
  const QrCapacityError(this.message);
  final String message;
  @override
  String toString() => 'QrCapacityError: $message';
}

/// Encodes [text] (UTF-8, byte mode) into a [QrMatrix]. Picks the smallest of
/// versions 1 to 5 that fits at EC level L, then the lowest-penalty mask.
QrMatrix encodeQr(String text) {
  final Uint8List data = Uint8List.fromList(_utf8Bytes(text));

  // EC level L: data codewords per version (single block) and EC codewords.
  const List<int> dataCodewordsByVersion = <int>[19, 34, 55, 80, 108]; // v1..v5
  const List<int> ecCodewordsByVersion = <int>[7, 10, 15, 20, 26]; // v1..v5

  int version = 0;
  for (int v = 1; v <= 5; v++) {
    final int dataCw = dataCodewordsByVersion[v - 1];
    // Byte mode: 4-bit mode + 8-bit count + data bytes, must fit in dataCw*8.
    final int neededBits = 4 + 8 + data.length * 8;
    if (neededBits <= dataCw * 8) {
      version = v;
      break;
    }
  }
  if (version == 0) {
    throw QrCapacityError('Payload of ${data.length} bytes exceeds the v5-L limit of 106 bytes.');
  }

  final int dataCodewords = dataCodewordsByVersion[version - 1];
  final int ecCodewords = ecCodewordsByVersion[version - 1];

  final List<int> codewords = _buildCodewords(data, dataCodewords, ecCodewords);
  return _drawQr(version, codewords);
}

// ---- Bit / codeword assembly ----------------------------------------------

List<int> _buildCodewords(Uint8List data, int dataCodewords, int ecCodewords) {
  final _BitBuffer bits = _BitBuffer();
  bits.append(0x4, 4); // byte mode indicator
  bits.append(data.length, 8); // char count (byte mode, versions 1..9)
  for (final int b in data) {
    bits.append(b, 8);
  }

  final int capacityBits = dataCodewords * 8;
  // Terminator: up to four zero bits.
  bits.append(0, (capacityBits - bits.length).clamp(0, 4));
  // Byte-align.
  bits.append(0, (8 - bits.length % 8) % 8);
  // Pad bytes alternate 0xEC / 0x11.
  for (int pad = 0xEC; bits.length < capacityBits; pad ^= 0xEC ^ 0x11) {
    bits.append(pad, 8);
  }

  final List<int> dataBytes = bits.toBytes();
  final List<int> divisor = _rsDivisor(ecCodewords);
  final List<int> ecBytes = _rsRemainder(dataBytes, divisor);
  return <int>[...dataBytes, ...ecBytes];
}

class _BitBuffer {
  final List<bool> _bits = <bool>[];

  int get length => _bits.length;

  void append(int value, int count) {
    for (int i = count - 1; i >= 0; i--) {
      _bits.add(((value >> i) & 1) != 0);
    }
  }

  List<int> toBytes() {
    final List<int> out = List<int>.filled((_bits.length + 7) >> 3, 0);
    for (int i = 0; i < _bits.length; i++) {
      if (_bits[i]) out[i >> 3] |= 1 << (7 - (i & 7));
    }
    return out;
  }
}

// ---- Reed-Solomon over GF(256), primitive polynomial 0x11D -----------------

int _gfMultiply(int x, int y) {
  int z = 0;
  for (int i = 7; i >= 0; i--) {
    z = (z << 1) ^ ((z >> 7) * 0x11D);
    z ^= ((y >> i) & 1) * x;
  }
  return z & 0xFF;
}

List<int> _rsDivisor(int degree) {
  final List<int> result = List<int>.filled(degree, 0);
  result[degree - 1] = 1;
  int root = 1;
  for (int i = 0; i < degree; i++) {
    for (int j = 0; j < result.length; j++) {
      result[j] = _gfMultiply(result[j], root);
      if (j + 1 < result.length) result[j] ^= result[j + 1];
    }
    root = _gfMultiply(root, 0x02);
  }
  return result;
}

List<int> _rsRemainder(List<int> data, List<int> divisor) {
  final List<int> result = List<int>.filled(divisor.length, 0);
  for (final int b in data) {
    final int factor = b ^ result[0];
    // Shift the register left by one (drop the leading term).
    for (int i = 0; i < result.length - 1; i++) {
      result[i] = result[i + 1];
    }
    result[result.length - 1] = 0;
    for (int i = 0; i < result.length; i++) {
      result[i] ^= _gfMultiply(divisor[i], factor);
    }
  }
  return result;
}

// ---- Matrix drawing --------------------------------------------------------

/// Alignment pattern centre coordinates per version (v1 has none).
const List<List<int>> _alignmentCoords = <List<int>>[
  <int>[], // v1
  <int>[6, 18], // v2
  <int>[6, 22], // v3
  <int>[6, 26], // v4
  <int>[6, 30], // v5
];

QrMatrix _drawQr(int version, List<int> codewords) {
  final int size = 21 + (version - 1) * 4;
  final List<List<bool>> modules =
      List<List<bool>>.generate(size, (_) => List<bool>.filled(size, false));
  final List<List<bool>> isFunction =
      List<List<bool>>.generate(size, (_) => List<bool>.filled(size, false));

  void setFn(int row, int col, bool dark) {
    if (row < 0 || row >= size || col < 0 || col >= size) return;
    modules[row][col] = dark;
    isFunction[row][col] = true;
  }

  // Finder patterns (with separators) at the three corners.
  void drawFinder(int cr, int cc) {
    for (int dr = -4; dr <= 4; dr++) {
      for (int dc = -4; dc <= 4; dc++) {
        final int dist = dr.abs() > dc.abs() ? dr.abs() : dc.abs();
        setFn(cr + dr, cc + dc, dist != 2 && dist != 4);
      }
    }
  }

  drawFinder(3, 3);
  drawFinder(3, size - 4);
  drawFinder(size - 4, 3);

  // Timing patterns.
  for (int i = 0; i < size; i++) {
    if (!isFunction[6][i]) setFn(6, i, i % 2 == 0);
    if (!isFunction[i][6]) setFn(i, 6, i % 2 == 0);
  }

  // Alignment patterns (skip the three finder-overlapping combinations).
  final List<int> coords = _alignmentCoords[version - 1];
  for (final int ar in coords) {
    for (final int ac in coords) {
      final bool overlapsFinder = (ar == 6 && ac == 6) ||
          (ar == 6 && ac == coords.last) ||
          (ar == coords.last && ac == 6);
      if (overlapsFinder) continue;
      for (int dr = -2; dr <= 2; dr++) {
        for (int dc = -2; dc <= 2; dc++) {
          final int dist = dr.abs() > dc.abs() ? dr.abs() : dc.abs();
          setFn(ar + dr, ac + dc, dist != 1);
        }
      }
    }
  }

  // Reserve the format-info modules (values filled after mask selection) and the
  // always-dark module.
  void reserveFormat() {
    for (int i = 0; i <= 5; i++) {
      isFunction[8][i] = true;
      isFunction[i][8] = true;
    }
    isFunction[8][7] = true;
    isFunction[8][8] = true;
    isFunction[7][8] = true;
    for (int i = 0; i < 8; i++) {
      isFunction[size - 1 - i][8] = true;
      isFunction[8][size - 1 - i] = true;
    }
    setFn(size - 8, 8, true); // always-dark module
  }

  reserveFormat();

  // Place the data + EC codewords in the zig-zag order.
  _drawCodewords(size, modules, isFunction, codewords);

  // Choose the lowest-penalty mask.
  int bestMask = 0;
  int bestPenalty = 1 << 30;
  for (int mask = 0; mask < 8; mask++) {
    _applyMask(size, modules, isFunction, mask);
    _drawFormat(size, modules, mask);
    final int penalty = _penalty(size, modules);
    if (penalty < bestPenalty) {
      bestPenalty = penalty;
      bestMask = mask;
    }
    _applyMask(size, modules, isFunction, mask); // XOR again to undo
  }
  _applyMask(size, modules, isFunction, bestMask);
  _drawFormat(size, modules, bestMask);

  return QrMatrix(size, modules);
}

void _drawCodewords(
  int size,
  List<List<bool>> modules,
  List<List<bool>> isFunction,
  List<int> codewords,
) {
  int i = 0; // bit index into the codeword stream
  for (int right = size - 1; right >= 1; right -= 2) {
    final int col0 = (right == 6) ? 5 : right;
    for (int vert = 0; vert < size; vert++) {
      for (int j = 0; j < 2; j++) {
        final int col = col0 - j;
        final bool upward = ((col0 + 1) & 2) == 0;
        final int row = upward ? size - 1 - vert : vert;
        if (!isFunction[row][col] && i < codewords.length * 8) {
          modules[row][col] = ((codewords[i >> 3] >> (7 - (i & 7))) & 1) != 0;
          i++;
        }
      }
    }
  }
}

void _applyMask(int size, List<List<bool>> modules, List<List<bool>> isFunction, int mask) {
  for (int row = 0; row < size; row++) {
    for (int col = 0; col < size; col++) {
      if (isFunction[row][col]) continue;
      final bool invert;
      switch (mask) {
        case 0:
          invert = (row + col) % 2 == 0;
        case 1:
          invert = row % 2 == 0;
        case 2:
          invert = col % 3 == 0;
        case 3:
          invert = (row + col) % 3 == 0;
        case 4:
          invert = (row ~/ 2 + col ~/ 3) % 2 == 0;
        case 5:
          invert = (row * col) % 2 + (row * col) % 3 == 0;
        case 6:
          invert = ((row * col) % 2 + (row * col) % 3) % 2 == 0;
        default:
          invert = ((row + col) % 2 + (row * col) % 3) % 2 == 0;
      }
      if (invert) modules[row][col] = !modules[row][col];
    }
  }
}

void _drawFormat(int size, List<List<bool>> modules, int mask) {
  // EC level L format bits = 0b01; combine with the 3-bit mask, BCH(15,5).
  final int data = (1 << 3) | mask;
  int rem = data;
  for (int i = 0; i < 10; i++) {
    rem = (rem << 1) ^ ((rem >> 9) * 0x537);
  }
  final int bits = ((data << 10) | rem) ^ 0x5412;

  bool bit(int i) => ((bits >> i) & 1) != 0;

  // First copy (around the top-left finder).
  for (int i = 0; i <= 5; i++) {
    modules[8][i] = bit(i);
  }
  modules[8][7] = bit(6);
  modules[8][8] = bit(7);
  modules[7][8] = bit(8);
  for (int i = 9; i < 15; i++) {
    modules[14 - i][8] = bit(i);
  }

  // Second copy (top-right and bottom-left).
  for (int i = 0; i < 8; i++) {
    modules[size - 1 - i][8] = bit(i);
  }
  for (int i = 8; i < 15; i++) {
    modules[8][size - 15 + i] = bit(i);
  }
  modules[size - 8][8] = true; // always-dark module
}

// Penalty scoring (four rules) for mask selection.
int _penalty(int size, List<List<bool>> modules) {
  int penalty = 0;

  // Rule 1: runs of five or more same-colour modules in rows and columns.
  for (int row = 0; row < size; row++) {
    int runColor = -1;
    int runLen = 0;
    for (int col = 0; col < size; col++) {
      final int c = modules[row][col] ? 1 : 0;
      if (c == runColor) {
        runLen++;
        if (runLen == 5) {
          penalty += 3;
        } else if (runLen > 5) {
          penalty += 1;
        }
      } else {
        runColor = c;
        runLen = 1;
      }
    }
  }
  for (int col = 0; col < size; col++) {
    int runColor = -1;
    int runLen = 0;
    for (int row = 0; row < size; row++) {
      final int c = modules[row][col] ? 1 : 0;
      if (c == runColor) {
        runLen++;
        if (runLen == 5) {
          penalty += 3;
        } else if (runLen > 5) {
          penalty += 1;
        }
      } else {
        runColor = c;
        runLen = 1;
      }
    }
  }

  // Rule 2: 2x2 blocks of the same colour.
  for (int row = 0; row < size - 1; row++) {
    for (int col = 0; col < size - 1; col++) {
      final bool a = modules[row][col];
      if (a == modules[row][col + 1] && a == modules[row + 1][col] && a == modules[row + 1][col + 1]) {
        penalty += 3;
      }
    }
  }

  // Rule 3: finder-like 1:1:3:1:1 patterns in rows and columns.
  const List<bool> patternA = <bool>[true, false, true, true, true, false, true, false, false, false, false];
  const List<bool> patternB = <bool>[false, false, false, false, true, false, true, true, true, false, true];
  bool matches(List<bool> window, List<bool> pattern) {
    for (int i = 0; i < 11; i++) {
      if (window[i] != pattern[i]) return false;
    }
    return true;
  }

  for (int row = 0; row < size; row++) {
    for (int col = 0; col <= size - 11; col++) {
      final List<bool> window = <bool>[for (int i = 0; i < 11; i++) modules[row][col + i]];
      if (matches(window, patternA) || matches(window, patternB)) penalty += 40;
    }
  }
  for (int col = 0; col < size; col++) {
    for (int row = 0; row <= size - 11; row++) {
      final List<bool> window = <bool>[for (int i = 0; i < 11; i++) modules[row + i][col]];
      if (matches(window, patternA) || matches(window, patternB)) penalty += 40;
    }
  }

  // Rule 4: proportion of dark modules.
  int dark = 0;
  for (int row = 0; row < size; row++) {
    for (int col = 0; col < size; col++) {
      if (modules[row][col]) dark++;
    }
  }
  final int total = size * size;
  final int percent = (dark * 100 / total).round();
  final int k = ((percent - 50).abs() + 4) ~/ 5;
  penalty += k * 10;

  return penalty;
}

// Minimal UTF-8 encoder (avoids importing dart:convert for one call).
List<int> _utf8Bytes(String s) {
  final List<int> out = <int>[];
  for (final int rune in s.runes) {
    if (rune < 0x80) {
      out.add(rune);
    } else if (rune < 0x800) {
      out.add(0xC0 | (rune >> 6));
      out.add(0x80 | (rune & 0x3F));
    } else if (rune < 0x10000) {
      out.add(0xE0 | (rune >> 12));
      out.add(0x80 | ((rune >> 6) & 0x3F));
      out.add(0x80 | (rune & 0x3F));
    } else {
      out.add(0xF0 | (rune >> 18));
      out.add(0x80 | ((rune >> 12) & 0x3F));
      out.add(0x80 | ((rune >> 6) & 0x3F));
      out.add(0x80 | (rune & 0x3F));
    }
  }
  return out;
}
