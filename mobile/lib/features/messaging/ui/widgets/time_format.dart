// Local time helpers (no intl in the F1 package set). Timestamps come off the
// wire in UTC (CONVENTIONS.md) and are shown in the device's local time. Copy is
// plain and warm, never an em dash.

/// A clock time like "14:05" in the device's local zone.
String formatClock(DateTime utc) {
  final DateTime local = utc.toLocal();
  final String hh = local.hour.toString().padLeft(2, '0');
  final String mm = local.minute.toString().padLeft(2, '0');
  return '$hh:$mm';
}

/// A short relative stamp for the "last synced as of ..." offline honesty line.
String formatRelative(DateTime utc, {DateTime? now}) {
  final DateTime reference = (now ?? DateTime.now()).toUtc();
  final Duration delta = reference.difference(utc.toUtc());
  if (delta.inSeconds < 45) return 'just now';
  if (delta.inMinutes < 60) return '${delta.inMinutes} min ago';
  if (delta.inHours < 24) return '${delta.inHours} hr ago';
  if (delta.inDays < 7) return '${delta.inDays} day${delta.inDays == 1 ? '' : 's'} ago';
  final DateTime local = utc.toLocal();
  return '${local.day}/${local.month}/${local.year}';
}

/// "last synced as of 14:05" plus a relative hint, for cache/offline stamps.
String syncedStamp(DateTime utc, {DateTime? now}) =>
    'Last synced ${formatRelative(utc, now: now)}, at ${formatClock(utc)}';
