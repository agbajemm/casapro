// BadgeFreshness: the honest-offline presentation rules for a badge
// (badge.md 5, SECURITY.md F-mobile 8). Turns a cached badge plus "now" into a
// display verdict: fresh vs stale, the "last valid as of" stamp, and whether
// the liveness shimmer may run (it must NEVER run on a stale badge, so it can
// never imply freshness it cannot guarantee).
import '../../api/models/badge.dart';

enum BadgeFreshnessState {
  /// Live: within the TTL window; liveness shimmer may run.
  fresh,

  /// Past TTL: still shown for gate dead zones, amber-stamped, liveness OFF.
  stale,
}

class BadgeFreshness {
  const BadgeFreshness({
    required this.state,
    required this.generatedAt,
    required this.showLiveness,
  });

  final BadgeFreshnessState state;
  final DateTime? generatedAt;

  /// Whether the liveness shimmer loop may run. False whenever stale, and false
  /// when the badge is not ACTIVE.
  final bool showLiveness;

  bool get isStale => state == BadgeFreshnessState.stale;

  /// Derives the freshness verdict. [now] is injectable for tests.
  factory BadgeFreshness.of(BadgeData badge, {DateTime? now}) {
    final DateTime moment = (now ?? DateTime.now()).toUtc();
    final bool stale = badge.isStaleAt(moment);
    return BadgeFreshness(
      state: stale ? BadgeFreshnessState.stale : BadgeFreshnessState.fresh,
      generatedAt: badge.generatedAt,
      // Liveness only when the server flagged it AND the badge is both active
      // and still fresh.
      showLiveness: badge.liveness && badge.isActive && !stale,
    );
  }

  /// The "last valid as of {local time}" label the badge always shows.
  /// Renders the local (device-timezone) wall clock; the caller may pass a
  /// formatter for richer copy.
  String stampLabel() {
    final DateTime? g = generatedAt;
    if (g == null) return 'Last valid time unknown';
    final DateTime local = g.toLocal();
    final String hh = local.hour.toString().padLeft(2, '0');
    final String mm = local.minute.toString().padLeft(2, '0');
    final String dd = local.day.toString().padLeft(2, '0');
    final String mo = local.month.toString().padLeft(2, '0');
    return 'Last valid as of $dd/$mo $hh:$mm';
  }
}
