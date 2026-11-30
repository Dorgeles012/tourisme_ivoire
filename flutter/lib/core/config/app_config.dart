import 'package:flutter/foundation.dart';

/// Environment configuration and application-wide constants for Tourisme Ivoire.
class AppConfig {
  AppConfig._();

  // Application metadata
  static const String appName = 'Tourisme Ivoire';
  static const String appTagline = 'Découvrez la Côte d\'Ivoire';
  static const String appVersion = '1.0.0';
  static const String defaultLocale = 'fr_FR';
  static const String defaultLanguageCode = 'fr';
  static const String defaultCountryCode = 'CI';

  // Environment overrides via --dart-define
  static const String _definedBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: '',
  );
  static const String _definedMediaUrl = String.fromEnvironment(
    'MEDIA_BASE_URL',
    defaultValue: '',
  );
  static const String _definedWebUrl = String.fromEnvironment(
    'WEB_BASE_URL',
    defaultValue: '',
  );

  /// Base URL for REST API v1 requests.
  ///
  /// Uses `--dart-define=API_BASE_URL=...` if provided; otherwise defaults
  /// to the Android emulator loopback in debug builds and production URL in release.
  static String get baseUrl {
    if (_definedBaseUrl.isNotEmpty) {
      return _trimTrailingSlash(_definedBaseUrl);
    }
    return kReleaseMode
        ? 'https://api.tourisme-ivoire.ci/api/v1'
        : 'http://10.0.2.2:8000/api/v1';
  }

  /// Root server URL used to resolve relative media/upload paths.
  static String get mediaBaseUrl {
    if (_definedMediaUrl.isNotEmpty) {
      return _trimTrailingSlash(_definedMediaUrl);
    }
    final api = baseUrl;
    if (api.endsWith('/api/v1')) {
      return api.substring(0, api.length - '/api/v1'.length);
    }
    return api;
  }

  /// Public website origin used when sharing destination links.
  static String get webBaseUrl => _definedWebUrl.isNotEmpty
      ? _trimTrailingSlash(_definedWebUrl)
      : mediaBaseUrl;

  // Network timeouts
  static const Duration connectTimeout = Duration(seconds: 20);
  static const Duration receiveTimeout = Duration(seconds: 30);
  static const Duration sendTimeout = Duration(seconds: 30);

  // Retry configuration
  static const int maxRetries = 3;
  static const Duration retryInitialDelay = Duration(milliseconds: 800);

  // Pagination & Caching
  static const int defaultPageSize = 15;
  static const int maxPageSize = 50;
  static const Duration defaultCacheDuration = Duration(minutes: 30);
  static const Duration shortCacheDuration = Duration(minutes: 5);
  static const Duration longCacheDuration = Duration(hours: 24);

  // Maps defaults (Abidjan, Côte d'Ivoire)
  static const double defaultLatitude = 5.3600;
  static const double defaultLongitude = -4.0083;
  static const double defaultMapZoom = 7.0;
  static const double detailMapZoom = 14.0;

  // Storage keys
  static const String themeModeKey = 'app_theme_mode';
  static const String onboardingCompletedKey = 'onboarding_completed';
  static const String localeKey = 'app_locale';
  static const String recentSearchesKey = 'recent_searches';
  static const String notificationsEnabledKey = 'notifications_enabled';

  // Secure storage keys
  static const String accessTokenKey = 'auth_access_token';
  static const String refreshTokenKey = 'auth_refresh_token';
  static const String tokenExpiryKey = 'auth_token_expiry';
  static const String userIdKey = 'auth_user_id';
  static const String fcmTokenKey = 'fcm_device_token';

  static String _trimTrailingSlash(String value) {
    return value.endsWith('/') ? value.substring(0, value.length - 1) : value;
  }
}
