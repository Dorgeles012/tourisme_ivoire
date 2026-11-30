/// Base exception for all application-level errors.
abstract class AppException implements Exception {
  final String message;
  final String? code;
  final int? statusCode;
  final dynamic data;

  const AppException({
    required this.message,
    this.code,
    this.statusCode,
    this.data,
  });

  @override
  String toString() =>
      '$runtimeType(message: $message, code: $code, statusCode: $statusCode)';
}

/// Thrown when the API server returns an error response or fails unexpectedly.
class ServerException extends AppException {
  final Map<String, dynamic>? errors;

  const ServerException({
    required super.message,
    super.code,
    super.statusCode,
    super.data,
    this.errors,
  });
}

/// Thrown when reading from or writing to local storage/cache fails.
class CacheException extends AppException {
  const CacheException({
    super.message = 'Erreur d\'accès au stockage local.',
    super.code = 'CACHE_ERROR',
    super.data,
  });
}

/// Thrown when no internet connection is available or a socket error occurs.
class NetworkException extends AppException {
  const NetworkException({
    super.message = 'Aucune connexion Internet disponible.',
    super.code = 'NETWORK_ERROR',
    super.data,
  });
}

/// Thrown when an HTTP request exceeds configured connection/receive timeouts.
class TimeoutException extends AppException {
  const TimeoutException({
    super.message = 'Le délai d\'attente de la connexion a expiré.',
    super.code = 'TIMEOUT_ERROR',
    super.statusCode = 408,
    super.data,
  });
}

/// Thrown when authentication fails or the access token is expired/invalid (401).
class UnauthorizedException extends AppException {
  const UnauthorizedException({
    super.message = 'Session expirée ou authentification requise.',
    super.code = 'UNAUTHORIZED',
    super.statusCode = 401,
    super.data,
  });
}

/// Thrown when the authenticated user lacks permissions (403).
class ForbiddenException extends AppException {
  const ForbiddenException({
    super.message = 'Accès refusé pour cette ressource.',
    super.code = 'FORBIDDEN',
    super.statusCode = 403,
    super.data,
  });
}

/// Thrown when a requested resource does not exist (404).
class NotFoundException extends AppException {
  const NotFoundException({
    super.message = 'Ressource introuvable.',
    super.code = 'NOT_FOUND',
    super.statusCode = 404,
    super.data,
  });
}

/// Thrown when the server rejects input due to validation rules (422).
class ValidationException extends ServerException {
  const ValidationException({
    super.message = 'Les données saisies ne sont pas valides.',
    super.code = 'VALIDATION_ERROR',
    super.statusCode = 422,
    super.errors,
    super.data,
  });
}

/// Thrown when an HTTP request is intentionally cancelled.
class CancelledException extends AppException {
  const CancelledException({
    super.message = 'La requête a été annulée.',
    super.code = 'REQUEST_CANCELLED',
    super.data,
  });
}
