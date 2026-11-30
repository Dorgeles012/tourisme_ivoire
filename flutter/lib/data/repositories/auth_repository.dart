import 'package:dio/dio.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';

class AuthRepository {
  final ApiClient api;
  final SecureStorage storage;
  AuthRepository(this.api, this.storage);

  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await api.post<dynamic>(
      '/auth/login',
      data: {'email': email.trim(), 'password': password},
      options: Options(extra: {'skipAuth': true}),
    );
    return _persist(response.data);
  }

  Future<Map<String, dynamic>> register(Map<String, dynamic> values) async {
    final response = await api.post<dynamic>(
      '/auth/register',
      data: values,
      options: Options(extra: {'skipAuth': true}),
    );
    return _persist(response.data);
  }

  Future<void> forgotPassword(String email) async {
    await api.post<dynamic>(
      '/auth/forgot-password',
      data: {'email': email.trim()},
      options: Options(extra: {'skipAuth': true}),
    );
  }

  Future<void> resetPassword(String token, String password) async {
    await api.post<dynamic>(
      '/auth/reset-password',
      data: {'token': token.trim(), 'password': password},
      options: Options(extra: {'skipAuth': true}),
    );
  }

  Future<void> logout() async {
    try {
      await api.post<void>('/auth/logout');
    } finally {
      await storage.clearAuthSession();
    }
  }

  Future<Map<String, dynamic>> _persist(dynamic response) async {
    if (response is! Map) throw const FormatException('Réponse API invalide.');
    final body = Map<String, dynamic>.from(response);
    final data = body['data'] is Map
        ? Map<String, dynamic>.from(body['data'] as Map)
        : body;
    final access = (data['access_token'] ?? data['token'])?.toString();
    final refresh = data['refresh_token']?.toString();
    if (access == null || access.isEmpty) {
      throw const FormatException('Jeton d’accès absent.');
    }
    await storage.saveTokens(accessToken: access, refreshToken: refresh ?? '');
    final user = data['user'];
    if (user is Map && user['id'] != null) {
      await storage.saveUserId(user['id'].toString());
    }
    return data;
  }
}
