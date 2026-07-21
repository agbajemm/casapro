// Idempotency-Key support (CONVENTIONS.md): money and access mutations send a
// UUID so replays within 24h return the original response. No uuid package is in
// the F1 set, so we generate a RFC-4122 v4 value from a secure RNG.
import 'dart:math';

String newIdempotencyKey() {
  final Random rng = Random.secure();
  final List<int> bytes = List<int>.generate(16, (_) => rng.nextInt(256));
  // Version 4, variant 10xx.
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;

  String hex(int start, int end) {
    final StringBuffer sb = StringBuffer();
    for (int i = start; i < end; i++) {
      sb.write(bytes[i].toRadixString(16).padLeft(2, '0'));
    }
    return sb.toString();
  }

  return '${hex(0, 4)}-${hex(4, 6)}-${hex(6, 8)}-${hex(8, 10)}-${hex(10, 16)}';
}
