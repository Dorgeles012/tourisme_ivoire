import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';
import 'package:tourisme_ivoire/core/errors/exceptions.dart';

/// Wrapper around [SharedPreferences] for typed preferences and TTL-based JSON caching.
class LocalStorage {
  final SharedPreferences _prefs;

  LocalStorage(this._prefs);

  /// Initializes and returns a [LocalStorage] instance.
  static Future<LocalStorage> init() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      return LocalStorage(prefs);
    } catch (e) {
      throw CacheException(
        message: 'Impossible d\'initialiser le stockage local: $e',
      );
    }
  }

  // Basic types
  String? getString(String key) => _prefs.getString(key);

  Future<bool> setString(String key, String value) =>
      _guard(() => _prefs.setString(key, value));

  bool? getBool(String key) => _prefs.getBool(key);

  Future<bool> setBool(String key, bool value) =>
      _guard(() => _prefs.setBool(key, value));

  int? getInt(String key) => _prefs.getInt(key);

  Future<bool> setInt(String key, int value) =>
      _guard(() => _prefs.setInt(key, value));

  double? getDouble(String key) => _prefs.getDouble(key);

  Future<bool> setDouble(String key, double value) =>
      _guard(() => _prefs.setDouble(key, value));

  List<String>? getStringList(String key) => _prefs.getStringList(key);

  Future<bool> setStringList(String key, List<String> value) =>
      _guard(() => _prefs.setStringList(key, value));

  bool containsKey(String key) => _prefs.containsKey(key);

  Future<bool> remove(String key) => _guard(() => _prefs.remove(key));

  Future<bool> clear() => _guard(() => _prefs.clear());

  // JSON helpers
  Future<bool> setJson(String key, Map<String, dynamic> json) {
    return _guard(() => _prefs.setString(key, jsonEncode(json)));
  }

  Map<String, dynamic>? getJson(String key) {
    final raw = _prefs.getString(key);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      return decoded is Map<String, dynamic> ? decoded : null;
    } catch (e) {
      throw CacheException(
        message: 'Erreur de lecture JSON pour la clé "$key": $e',
      );
    }
  }

  Future<bool> setJsonList(String key, List<Map<String, dynamic>> list) {
    return _guard(() => _prefs.setString(key, jsonEncode(list)));
  }

  List<Map<String, dynamic>>? getJsonList(String key) {
    final raw = _prefs.getString(key);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      if (decoded is List) {
        return decoded.whereType<Map<String, dynamic>>().toList();
      }
      return null;
    } catch (e) {
      throw CacheException(
        message: 'Erreur de lecture de liste JSON pour "$key": $e',
      );
    }
  }

  // TTL-based cache helpers
  static const String _cacheTimestampSuffix = '_cached_at';

  /// Stores arbitrary JSON-serializable [data] under [key] with a timestamp.
  Future<bool> setCachedData(String key, dynamic data) {
    return _guard(() async {
      final encoded = jsonEncode(data);
      final savedData = await _prefs.setString(key, encoded);
      final savedTs = await _prefs.setInt(
        '$key$_cacheTimestampSuffix',
        DateTime.now().millisecondsSinceEpoch,
      );
      return savedData && savedTs;
    });
  }

  /// Retrieves cached data for [key], returning `null` if missing or expired.
  ///
  /// Set [ignoreExpiry] to `true` for offline fallback reads.
  dynamic getCachedData(
    String key, {
    Duration ttl = AppConfig.defaultCacheDuration,
    bool ignoreExpiry = false,
  }) {
    final raw = _prefs.getString(key);
    if (raw == null || raw.isEmpty) return null;

    if (!ignoreExpiry) {
      final timestamp = _prefs.getInt('$key$_cacheTimestampSuffix');
      if (timestamp == null) return null;
      final cachedAt = DateTime.fromMillisecondsSinceEpoch(timestamp);
      if (DateTime.now().difference(cachedAt) > ttl) {
        return null;
      }
    }

    try {
      return jsonDecode(raw);
    } catch (_) {
      return null;
    }
  }

  Future<bool> removeCachedData(String key) {
    return _guard(() async {
      final a = await _prefs.remove(key);
      final b = await _prefs.remove('$key$_cacheTimestampSuffix');
      return a || b;
    });
  }

  Future<T> _guard<T>(Future<T> Function() action) async {
    try {
      return await action();
    } catch (e) {
      if (e is CacheException) rethrow;
      throw CacheException(message: 'Erreur de stockage local: $e');
    }
  }
}
