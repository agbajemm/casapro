// Tolerant JSON coercion helpers shared by the hand-written DTOs. The server is
// the contract, but these guard against nulls and numeric-string drift without
// throwing mid-parse.

int asInt(Object? value, {int fallback = 0}) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value) ?? fallback;
  return fallback;
}

int? asIntOrNull(Object? value) {
  if (value == null) return null;
  return asInt(value);
}

String asString(Object? value, {String fallback = ''}) {
  if (value is String) return value;
  if (value == null) return fallback;
  return '$value';
}

bool asBool(Object? value) {
  if (value is bool) return value;
  if (value is num) return value != 0;
  if (value is String) return value == 'true' || value == '1';
  return false;
}

Map<String, dynamic> asMap(Object? value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return value.map((Object? k, Object? v) => MapEntry<String, dynamic>('$k', v));
  return <String, dynamic>{};
}

List<Map<String, dynamic>> asMapList(Object? value) {
  if (value is List) {
    return <Map<String, dynamic>>[for (final Object? e in value) asMap(e)];
  }
  return const <Map<String, dynamic>>[];
}

DateTime? asDateTime(Object? value) {
  if (value is String) return DateTime.tryParse(value)?.toUtc();
  return null;
}
