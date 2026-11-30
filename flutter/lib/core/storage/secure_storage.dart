import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';
import 'package:tourisme_ivoire/core/errors/exceptions.dart';

/// Secure key-value storage wrapper for JWT tokens and sensitive user data.
class SecureStorage {
  final FlutterSecureStorage _storage;

  SecureStorage({FlutterSecureStorage? storage})
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(encryptedSharedPreferences: true),
              iOptions: IOSOptions(
                accessibility: KeychainAccessibility.first_unlock_this_device,
              ),
            );

  Future<String?> getAccessToken() => read(AppConfig.accessTokenKey);

  Future<void> saveAccessToken(String token) =>
      write(AppConfig.accessTokenKey, token);

  Future<String?> getRefreshToken() => read(AppConfig.refreshTokenKey);

  Future<void> saveRefreshToken(String token) =>
      write(AppConfig.refreshTokenKey, token);

  Future<void> saveTokens({
    required String accessToken,
    String? refreshToken,
    DateTime? expiresAt,
  }) async {
    await saveAccessToken(accessToken);
    if (refreshToken != null && refreshToken.isNotEmpty) {
      await saveRefreshToken(refreshToken);
    }
    if (expiresAt != null) {
      await write(
        AppConfig.tokenExpiryKey,
        expiresAt.toIso8601String(),
      );
    }
  }

  Future<DateTime?> getTokenExpiry() async {
    final raw = await read(AppConfig.tokenExpiryKey);
    if (raw == null || raw.isEmpty) return null;
    return DateTime.tryParse(raw);
  }

  Future<bool> hasValidSession() async {
    final token = await getAccessToken();
    if (token == null || token.isEmpty) return false;
    final expiry = await getTokenExpiry();
    if (expiry != null && DateTime.now().isAfter(expiry)) {
      final refresh = await getRefreshToken();
      return refresh != null && refresh.isNotEmpty;
    }
    return true;
  }

  Future<void> saveUserId(String userId) => write(AppConfig.userIdKey, userId);

  Future<String?> getUserId() => read(AppConfig.userIdKey);

  Future<void> saveFcmToken(String token) => write(AppConfig.fcmTokenKey, token);

  Future<String?> getFcmToken() => read(AppConfig.fcmTokenKey);

  Future<void> clearAuthSession() async {
    await delete(AppConfig.accessTokenKey);
    await delete(AppConfig.refreshTokenKey);
    await delete(AppConfig.tokenExpiryKey);
    await delete(AppConfig.userIdKey);
  }

  Future<String?> read(String key) async {
    try {
      return await _storage.read(key: key);
    } catch (e) {
      throw CacheException(
        message: 'Erreur de lecture sécurisée pour "$key": $e',
      );
    }
  }

  Future<void> write(String key, String value) async {
    try {
      await _storage.write(key: key, value: value);
    } catch (e) {
      throw CacheException(
        message: 'Erreur d\'écriture sécurisée pour "$key": $e',
      );
    }
  }

  Future<void> delete(String key) async {
    try {
      await _storage.delete(key: key);
    } catch (e) {
      throw CacheException(
        message: 'Erreur de suppression sécurisée pour "$key": $e',
      );
    }
  }

  Future<void> clearAll() async {
    try {
      await _storage.deleteAll();
    } catch (e) {
      throw CacheException(
        message: 'Erreur lors du nettoyage du stockage sécurisé: $e',
      );
    }
  }
}
