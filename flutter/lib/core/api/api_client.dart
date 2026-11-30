import 'dart:async';
import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:tourisme_ivoire/core/api/api_endpoints.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';
import 'package:tourisme_ivoire/core/constants/strings.dart';
import 'package:tourisme_ivoire/core/errors/exceptions.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';

/// Dio-based HTTP client configured with JWT auth, retry, logging, and error mapping.
class ApiClient {
  late final Dio _dio;
  late final Dio _refreshDio;
  final SecureStorage _secureStorage;
  final NetworkInfo _networkInfo;
  final VoidCallback? onUnauthorized;

  ApiClient({
    required SecureStorage secureStorage,
    required NetworkInfo networkInfo,
    String? baseUrl,
    this.onUnauthorized,
  })  : _secureStorage = secureStorage,
        _networkInfo = networkInfo {
    final resolvedBaseUrl = baseUrl ?? AppConfig.baseUrl;

    final options = BaseOptions(
      baseUrl: resolvedBaseUrl,
      connectTimeout: AppConfig.connectTimeout,
      receiveTimeout: AppConfig.receiveTimeout,
      sendTimeout: AppConfig.sendTimeout,
      headers: const {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Accept-Language': AppConfig.defaultLanguageCode,
      },
      responseType: ResponseType.json,
    );

    _dio = Dio(options);
    _refreshDio = Dio(options);

    _dio.interceptors.addAll([
      _ConnectivityInterceptor(_networkInfo),
      _AuthInterceptor(
        dio: _dio,
        refreshDio: _refreshDio,
        secureStorage: _secureStorage,
        onUnauthorized: onUnauthorized,
      ),
      _RetryInterceptor(dio: _dio),
      if (kDebugMode) _LoggingInterceptor(),
      _ErrorMappingInterceptor(),
    ]);
  }

  Dio get dio => _dio;

  Future<Response<T>> get<T>(
    String path, {
    Map<String, dynamic>? queryParameters,
    Options? options,
    CancelToken? cancelToken,
  }) {
    return _execute(
      () => _dio.get<T>(
        path,
        queryParameters: queryParameters,
        options: options,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> post<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
    CancelToken? cancelToken,
  }) {
    return _execute(
      () => _dio.post<T>(
        path,
        data: data,
        queryParameters: queryParameters,
        options: options,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> put<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
    CancelToken? cancelToken,
  }) {
    return _execute(
      () => _dio.put<T>(
        path,
        data: data,
        queryParameters: queryParameters,
        options: options,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> patch<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
    CancelToken? cancelToken,
  }) {
    return _execute(
      () => _dio.patch<T>(
        path,
        data: data,
        queryParameters: queryParameters,
        options: options,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> delete<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
    CancelToken? cancelToken,
  }) {
    return _execute(
      () => _dio.delete<T>(
        path,
        data: data,
        queryParameters: queryParameters,
        options: options,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> uploadFile<T>(
    String path, {
    required String filePath,
    String fieldName = 'file',
    Map<String, dynamic>? extraFields,
    ProgressCallback? onSendProgress,
    CancelToken? cancelToken,
  }) async {
    final formData = FormData.fromMap({
      if (extraFields != null) ...extraFields,
      fieldName: await MultipartFile.fromFile(filePath),
    });

    return _execute(
      () => _dio.post<T>(
        path,
        data: formData,
        options: Options(contentType: 'multipart/form-data'),
        onSendProgress: onSendProgress,
        cancelToken: cancelToken,
      ),
    );
  }

  Future<Response<T>> _execute<T>(
    Future<Response<T>> Function() request,
  ) async {
    try {
      return await request();
    } on DioException catch (e) {
      if (e.error is AppException) {
        throw e.error as AppException;
      }
      throw _mapDioException(e);
    }
  }
}

/// Checks connectivity before dispatching network calls.
class _ConnectivityInterceptor extends Interceptor {
  final NetworkInfo _networkInfo;

  _ConnectivityInterceptor(this._networkInfo);

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final isConnected = await _networkInfo.isConnected;
    if (!isConnected) {
      handler.reject(
        DioException(
          requestOptions: options,
          type: DioExceptionType.connectionError,
          error: const NetworkException(
            message: AppStrings.errorNetworkMessage,
          ),
        ),
      );
      return;
    }
    handler.next(options);
  }
}

/// Injects Bearer token and transparently refreshes expired JWT tokens on 401.
class _AuthInterceptor extends QueuedInterceptor {
  final Dio dio;
  final Dio refreshDio;
  final SecureStorage secureStorage;
  final VoidCallback? onUnauthorized;

  _AuthInterceptor({
    required this.dio,
    required this.refreshDio,
    required this.secureStorage,
    this.onUnauthorized,
  });

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    if (options.extra['skipAuth'] != true) {
      final token = await secureStorage.getAccessToken();
      if (token != null && token.isNotEmpty) {
        options.headers['Authorization'] = 'Bearer $token';
      }
    }
    handler.next(options);
  }

  @override
  Future<void> onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    final statusCode = err.response?.statusCode;
    final options = err.requestOptions;

    final isAuthEndpoint = options.path.contains(ApiEndpoints.login) ||
        options.path.contains(ApiEndpoints.register) ||
        options.path.contains(ApiEndpoints.refreshToken);

    if (statusCode == 401 &&
        !isAuthEndpoint &&
        options.extra['authRetried'] != true) {
      final refreshed = await _tryRefreshToken();
      if (refreshed) {
        final newToken = await secureStorage.getAccessToken();
        options.headers['Authorization'] = 'Bearer $newToken';
        options.extra['authRetried'] = true;
        try {
          final response = await dio.fetch<dynamic>(options);
          handler.resolve(response);
          return;
        } on DioException catch (retryError) {
          handler.next(retryError);
          return;
        }
      } else {
        await secureStorage.clearAuthSession();
        onUnauthorized?.call();
      }
    }

    handler.next(err);
  }

  Future<bool> _tryRefreshToken() async {
    try {
      final refreshToken = await secureStorage.getRefreshToken();
      if (refreshToken == null || refreshToken.isEmpty) {
        return false;
      }

      final response = await refreshDio.post<dynamic>(
        ApiEndpoints.refreshToken,
        data: {'refresh_token': refreshToken},
      );

      if (response.statusCode == 200 && response.data is Map<String, dynamic>) {
        final body = response.data as Map<String, dynamic>;
        final data = body['data'] is Map<String, dynamic>
            ? body['data'] as Map<String, dynamic>
            : body;

        final newAccessToken =
            (data['access_token'] ?? data['token'])?.toString();
        final newRefreshToken = data['refresh_token']?.toString();

        if (newAccessToken != null && newAccessToken.isNotEmpty) {
          await secureStorage.saveTokens(
            accessToken: newAccessToken,
            refreshToken: newRefreshToken ?? refreshToken,
          );
          return true;
        }
      }
      return false;
    } catch (_) {
      return false;
    }
  }
}

/// Retries transient network or 5xx errors with exponential backoff.
class _RetryInterceptor extends Interceptor {
  final Dio dio;

  _RetryInterceptor({required this.dio});

  @override
  Future<void> onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    final options = err.requestOptions;
    if (options.extra['disableRetry'] == true) {
      handler.next(err);
      return;
    }

    final attempt = (options.extra['retryCount'] as int?) ?? 0;
    if (attempt >= AppConfig.maxRetries || !_shouldRetry(err)) {
      handler.next(err);
      return;
    }

    final delay = AppConfig.retryInitialDelay * (1 << attempt);
    await Future<void>.delayed(delay);

    options.extra['retryCount'] = attempt + 1;
    try {
      final response = await dio.fetch<dynamic>(options);
      handler.resolve(response);
    } on DioException catch (retryError) {
      handler.next(retryError);
    }
  }

  bool _shouldRetry(DioException err) {
    if (err.error is NetworkException) {
      return false;
    }
    if (err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.receiveTimeout ||
        err.type == DioExceptionType.sendTimeout ||
        err.type == DioExceptionType.connectionError) {
      return true;
    }
    final statusCode = err.response?.statusCode ?? 0;
    final method = err.requestOptions.method.toUpperCase();
    final isIdempotent = method == 'GET' || method == 'HEAD' || method == 'OPTIONS';
    return isIdempotent && statusCode >= 500;
  }
}

/// Debug-only HTTP logger that redacts Authorization headers.
class _LoggingInterceptor extends Interceptor {
  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final sanitizedHeaders = Map<String, dynamic>.from(options.headers);
    if (sanitizedHeaders.containsKey('Authorization')) {
      sanitizedHeaders['Authorization'] = 'Bearer ***';
    }
    debugPrint('[API ->] ${options.method} ${options.uri}');
    if (options.queryParameters.isNotEmpty) {
      debugPrint('[API Query] ${options.queryParameters}');
    }
    if (options.data != null && options.data is! FormData) {
      debugPrint('[API Body] ${options.data}');
    }
    handler.next(options);
  }

  @override
  void onResponse(
    Response<dynamic> response,
    ResponseInterceptorHandler handler,
  ) {
    debugPrint(
      '[API <-] ${response.statusCode} ${response.requestOptions.uri}',
    );
    handler.next(response);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    debugPrint(
      '[API ERR] ${err.response?.statusCode ?? err.type.name} '
      '${err.requestOptions.uri} -> ${err.message}',
    );
    handler.next(err);
  }
}

/// Converts [DioException] into strongly-typed [AppException] attached to `err.error`.
class _ErrorMappingInterceptor extends Interceptor {
  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    if (err.error is AppException) {
      handler.next(err);
      return;
    }
    final mapped = _mapDioException(err);
    handler.next(
      DioException(
        requestOptions: err.requestOptions,
        response: err.response,
        type: err.type,
        error: mapped,
        message: mapped.message,
      ),
    );
  }
}

AppException _mapDioException(DioException err) {
  switch (err.type) {
    case DioExceptionType.connectionTimeout:
    case DioExceptionType.sendTimeout:
    case DioExceptionType.receiveTimeout:
    case DioExceptionType.transformTimeout:
      return const TimeoutException(message: AppStrings.errorTimeoutMessage);
    case DioExceptionType.cancel:
      return const CancelledException();
    case DioExceptionType.connectionError:
      return const NetworkException(message: AppStrings.errorNetworkMessage);
    case DioExceptionType.badCertificate:
      return const ServerException(
        message: 'Certificat de sécurité du serveur invalide.',
        code: 'BAD_CERTIFICATE',
      );
    case DioExceptionType.unknown:
      if (err.error is SocketException) {
        return const NetworkException(message: AppStrings.errorNetworkMessage);
      }
      return ServerException(
        message: err.message ?? AppStrings.errorGenericMessage,
        code: 'UNKNOWN_ERROR',
      );
    case DioExceptionType.badResponse:
      return _mapStatusCodeToException(err.response);
  }
}

AppException _mapStatusCodeToException(Response<dynamic>? response) {
  final statusCode = response?.statusCode ?? 500;
  final data = response?.data;

  String message = AppStrings.errorServerMessage;
  String? errorCode;
  Map<String, dynamic>? errors;

  if (data is Map<String, dynamic>) {
    if (data['message'] != null && data['message'].toString().isNotEmpty) {
      message = data['message'].toString();
    }
    errorCode = data['error_code']?.toString();
    if (data['errors'] is Map<String, dynamic>) {
      errors = data['errors'] as Map<String, dynamic>;
    }
  }

  switch (statusCode) {
    case 401:
      return UnauthorizedException(
        message: message == AppStrings.errorServerMessage
            ? AppStrings.errorUnauthorizedMessage
            : message,
        code: errorCode ?? 'UNAUTHORIZED',
        data: data,
      );
    case 403:
      return ForbiddenException(
        message: message == AppStrings.errorServerMessage
            ? AppStrings.errorForbiddenMessage
            : message,
        code: errorCode ?? 'FORBIDDEN',
        data: data,
      );
    case 404:
      return NotFoundException(
        message: message == AppStrings.errorServerMessage
            ? AppStrings.errorNotFoundMessage
            : message,
        code: errorCode ?? 'NOT_FOUND',
        data: data,
      );
    case 422:
      return ValidationException(
        message: message,
        code: errorCode ?? 'VALIDATION_ERROR',
        errors: errors,
        data: data,
      );
    default:
      return ServerException(
        message: message,
        code: errorCode ?? 'HTTP_$statusCode',
        statusCode: statusCode,
        errors: errors,
        data: data,
      );
  }
}
