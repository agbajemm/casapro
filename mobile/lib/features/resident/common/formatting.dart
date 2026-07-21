// Small local-time formatting helpers shared across resident surfaces. The API
// speaks ISO-8601 UTC (CONVENTIONS.md); the resident always reads local
// (Africa/Lagos default) wall-clock. Kept dependency-free (no intl in the F1
// package set) so `flutter analyze` stays deterministic.

String _two(int v) => v.toString().padLeft(2, '0');

const List<String> _months = <String>[
  'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
  'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
];

/// "14:05" local.
String formatLocalTime(DateTime? utc) {
  if (utc == null) return '';
  final DateTime l = utc.toLocal();
  return '${_two(l.hour)}:${_two(l.minute)}';
}

/// "20 Jul, 14:05" local.
String formatLocalDateTime(DateTime? utc) {
  if (utc == null) return '';
  final DateTime l = utc.toLocal();
  return '${l.day} ${_months[l.month - 1]}, ${_two(l.hour)}:${_two(l.minute)}';
}

/// "20 Jul 2026" local.
String formatLocalDate(DateTime? utc) {
  if (utc == null) return '';
  final DateTime l = utc.toLocal();
  return '${l.day} ${_months[l.month - 1]} ${l.year}';
}

/// A gentle relative label for "last synced" style stamps.
String formatRelative(DateTime? utc, {DateTime? now}) {
  if (utc == null) return 'unknown';
  final DateTime moment = (now ?? DateTime.now()).toUtc();
  final Duration d = moment.difference(utc.toUtc());
  if (d.inSeconds < 45) return 'just now';
  if (d.inMinutes < 60) return '${d.inMinutes} min ago';
  if (d.inHours < 24) return '${d.inHours} h ago';
  return formatLocalDate(utc);
}
