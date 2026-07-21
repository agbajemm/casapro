// Envelope parsing (CONVENTIONS.md): success is `{ data, meta }`; lists carry
// `meta.next_cursor` for cursor pagination and `meta.unread_count` on the
// notifications delta endpoints. These helpers keep every call site consistent.

/// A single-resource response: `data` plus optional `meta`.
class ApiResponse<T> {
  const ApiResponse({required this.data, this.meta = const <String, dynamic>{}});

  final T data;
  final Map<String, dynamic> meta;

  /// Whether the server flagged this as an idempotent replay
  /// (`meta.idempotent_replay: true`).
  bool get isIdempotentReplay => meta['idempotent_replay'] == true;
}

/// A cursor-paginated list response.
class ApiListResponse<T> {
  const ApiListResponse({
    required this.data,
    this.nextCursor,
    this.perPage,
    this.unreadCount,
    this.meta = const <String, dynamic>{},
  });

  final List<T> data;
  final String? nextCursor;
  final int? perPage;

  /// Present on the notifications endpoints (`meta.unread_count`).
  final int? unreadCount;
  final Map<String, dynamic> meta;

  bool get hasMore => nextCursor != null;
}

/// Extracts the `data` node and maps it with [fromJson].
ApiResponse<T> parseObject<T>(Object? body, T Function(Map<String, dynamic>) fromJson) {
  final Map<String, dynamic> map = _asMap(body);
  final Map<String, dynamic> meta = _asMap(map['meta']);
  final Object? data = map['data'];
  return ApiResponse<T>(data: fromJson(_asMap(data)), meta: meta);
}

/// Extracts a `data` list and maps each element, reading pagination from `meta`.
ApiListResponse<T> parseList<T>(Object? body, T Function(Map<String, dynamic>) fromJson) {
  final Map<String, dynamic> map = _asMap(body);
  final Map<String, dynamic> meta = _asMap(map['meta']);
  final Object? data = map['data'];
  final List<T> items = <T>[
    if (data is List)
      for (final Object? item in data) fromJson(_asMap(item)),
  ];
  return ApiListResponse<T>(
    data: items,
    nextCursor: meta['next_cursor'] as String?,
    perPage: (meta['per_page'] as num?)?.toInt(),
    unreadCount: (meta['unread_count'] as num?)?.toInt(),
    meta: meta,
  );
}

Map<String, dynamic> _asMap(Object? value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return value.map((Object? k, Object? v) => MapEntry<String, dynamic>('$k', v));
  return <String, dynamic>{};
}
