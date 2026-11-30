import 'package:flutter/foundation.dart';
import 'package:tourisme_ivoire/core/constants/strings.dart';
import 'package:tourisme_ivoire/core/errors/exceptions.dart';

/// Domain-level failure representation returned by repositories and providers.
@immutable
abstract class Failure {
  final String message;
  final String? code;
  final int? statusCode;

  const Failure({
    required this.message,
    this.code,
    this.statusCode,
  });

  /// Maps any [Exception] or [Object] into a user-friendly [Failure].
  factory Failure.fromException(Object error) {
    if (error is NetworkException) {
      return NetworkFailure(message: error.message, code: error.code);
    }
    if (error is TimeoutException) {
      return TimeoutFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
      );
    }
    if (error is UnauthorizedException) {
      return AuthFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
      );
    }
    if (error is ForbiddenException) {
      return AuthFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
      );
    }
    if (error is NotFoundException) {
      return NotFoundFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
      );
    }
    if (error is ValidationException) {
      return ValidationFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
        fieldErrors: error.errors,
      );
    }
    if (error is ServerException) {
      return ServerFailure(
        message: error.message,
        code: error.code,
        statusCode: error.statusCode,
      );
    }
    if (error is CacheException) {
      return CacheFailure(message: error.message, code: error.code);
    }
    if (error is Failure) {
      return error;
    }
    return UnexpectedFailure(message: error.toString());
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is Failure &&
        other.runtimeType == runtimeType &&
        other.message == message &&
        other.code == code &&
        other.statusCode == statusCode;
  }

  @override
  int get hashCode => Object.hash(runtimeType, message, code, statusCode);

  @override
  String toString() =>
      '$runtimeType(message: $message, code: $code, statusCode: $statusCode)';
}

class ServerFailure extends Failure {
  const ServerFailure({
    super.message = AppStrings.errorServerMessage,
    super.code = 'SERVER_ERROR',
    super.statusCode,
  });
}

class CacheFailure extends Failure {
  const CacheFailure({
    super.message = AppStrings.errorCacheMessage,
    super.code = 'CACHE_ERROR',
  });
}

class NetworkFailure extends Failure {
  const NetworkFailure({
    super.message = AppStrings.errorNetworkMessage,
    super.code = 'NETWORK_ERROR',
  });
}

class TimeoutFailure extends Failure {
  const TimeoutFailure({
    super.message = AppStrings.errorTimeoutMessage,
    super.code = 'TIMEOUT_ERROR',
    super.statusCode = 408,
  });
}

class AuthFailure extends Failure {
  const AuthFailure({
    super.message = AppStrings.errorUnauthorizedMessage,
    super.code = 'AUTH_ERROR',
    super.statusCode = 401,
  });
}

class NotFoundFailure extends Failure {
  const NotFoundFailure({
    super.message = AppStrings.errorNotFoundMessage,
    super.code = 'NOT_FOUND',
    super.statusCode = 404,
  });
}

class ValidationFailure extends Failure {
  final Map<String, dynamic>? fieldErrors;

  const ValidationFailure({
    super.message = 'Les données saisies sont invalides.',
    super.code = 'VALIDATION_ERROR',
    super.statusCode = 422,
    this.fieldErrors,
  });

  /// Returns the first validation error message for a given [field], if any.
  String? firstFieldError(String field) {
    final value = fieldErrors?[field];
    if (value is List && value.isNotEmpty) {
      return value.first.toString();
    }
    if (value is String && value.isNotEmpty) {
      return value;
    }
    return null;
  }
}

class UnexpectedFailure extends Failure {
  const UnexpectedFailure({
    super.message = AppStrings.errorGenericMessage,
    super.code = 'UNEXPECTED_ERROR',
  });
}
