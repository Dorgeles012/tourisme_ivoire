/// Pagination metadata returned inside `meta.pagination` by the backend API.
class PaginationMeta {
  final int total;
  final int perPage;
  final int currentPage;
  final int lastPage;
  final int from;
  final int to;
  final bool hasMore;

  const PaginationMeta({
    required this.total,
    required this.perPage,
    required this.currentPage,
    required this.lastPage,
    required this.from,
    required this.to,
    required this.hasMore,
  });

  factory PaginationMeta.fromJson(Map<String, dynamic> json) {
    final currentPage = _toInt(json['current_page'], defaultValue: 1);
    final lastPage = _toInt(json['last_page'], defaultValue: 1);
    return PaginationMeta(
      total: _toInt(json['total']),
      perPage: _toInt(json['per_page'], defaultValue: 15),
      currentPage: currentPage,
      lastPage: lastPage,
      from: _toInt(json['from']),
      to: _toInt(json['to']),
      hasMore: json['has_more'] is bool
          ? json['has_more'] as bool
          : currentPage < lastPage,
    );
  }

  Map<String, dynamic> toJson() => {
        'total': total,
        'per_page': perPage,
        'current_page': currentPage,
        'last_page': lastPage,
        'from': from,
        'to': to,
        'has_more': hasMore,
      };

  static int _toInt(dynamic value, {int defaultValue = 0}) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    if (value is String) return int.tryParse(value) ?? defaultValue;
    return defaultValue;
  }
}

/// Generic wrapper matching the Tourisme Ivoire REST API response contract.
class ApiResponse<T> {
  final bool success;
  final String message;
  final T? data;
  final Map<String, dynamic>? meta;
  final PaginationMeta? pagination;
  final String? errorCode;
  final Map<String, dynamic>? errors;
  final int? statusCode;

  const ApiResponse({
    required this.success,
    required this.message,
    this.data,
    this.meta,
    this.pagination,
    this.errorCode,
    this.errors,
    this.statusCode,
  });

  bool get hasData => data != null;
  bool get hasNextPage => pagination?.hasMore ?? false;

  /// Creates an [ApiResponse] from a decoded JSON map.
  ///
  /// [fromJsonT] converts the raw `data` field into [T].
  factory ApiResponse.fromJson(
    Map<String, dynamic> json, {
    T Function(dynamic json)? fromJsonT,
    int? statusCode,
  }) {
    final rawMeta = json['meta'] is Map<String, dynamic>
        ? json['meta'] as Map<String, dynamic>
        : null;

    PaginationMeta? pagination;
    if (rawMeta != null && rawMeta['pagination'] is Map<String, dynamic>) {
      pagination = PaginationMeta.fromJson(
        rawMeta['pagination'] as Map<String, dynamic>,
      );
    }

    final rawData = json['data'];
    final parsedData = rawData != null
        ? (fromJsonT != null ? fromJsonT(rawData) : rawData as T?)
        : null;

    return ApiResponse<T>(
      success: json['success'] is bool ? json['success'] as bool : true,
      message: (json['message'] ?? '').toString(),
      data: parsedData,
      meta: rawMeta,
      pagination: pagination,
      errorCode: json['error_code']?.toString(),
      errors: json['errors'] is Map<String, dynamic>
          ? json['errors'] as Map<String, dynamic>
          : null,
      statusCode: statusCode,
    );
  }

  /// Helper for endpoints returning a paginated `List<Item>` in `data`.
  static ApiResponse<List<E>> fromPaginatedJson<E>(
    Map<String, dynamic> json,
    E Function(Map<String, dynamic> itemJson) itemFromJson, {
    int? statusCode,
  }) {
    return ApiResponse<List<E>>.fromJson(
      json,
      statusCode: statusCode,
      fromJsonT: (rawData) {
        if (rawData is List) {
          return rawData
              .whereType<Map<String, dynamic>>()
              .map(itemFromJson)
              .toList();
        }
        return <E>[];
      },
    );
  }

  factory ApiResponse.success({
    T? data,
    String message = '',
    Map<String, dynamic>? meta,
    PaginationMeta? pagination,
    int? statusCode = 200,
  }) {
    return ApiResponse<T>(
      success: true,
      message: message,
      data: data,
      meta: meta,
      pagination: pagination,
      statusCode: statusCode,
    );
  }

  factory ApiResponse.error({
    required String message,
    String? errorCode,
    Map<String, dynamic>? errors,
    int? statusCode,
  }) {
    return ApiResponse<T>(
      success: false,
      message: message,
      errorCode: errorCode,
      errors: errors,
      statusCode: statusCode,
    );
  }
}
