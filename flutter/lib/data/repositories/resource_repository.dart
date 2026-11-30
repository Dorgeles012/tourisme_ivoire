import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';

/// API-backed operations shared by the destination, region, event and CMS feeds.
class ResourceRepository {
  final ApiClient api;
  ResourceRepository(this.api);

  Future<List<ContentItem>> list(
    String endpoint,
    String type, {
    int page = 1,
    int perPage = 20,
    Map<String, dynamic> filters = const {},
  }) async {
    final response = await api.get<dynamic>(
      endpoint,
      queryParameters: {'page': page, 'per_page': perPage, ...filters},
    );
    final body = response.data;
    final data = body is Map ? body['data'] : null;
    final rows = data is Map ? data['data'] : data;
    if (rows is! List) return const [];
    return rows
        .whereType<Map>()
        .map(
          (row) => ContentItem.fromJson(Map<String, dynamic>.from(row), type),
        )
        .toList();
  }

  Future<ContentItem> detail(
    String endpoint,
    String type,
    Object idOrSlug,
  ) async {
    final response = await api.get<dynamic>('$endpoint/$idOrSlug');
    final body = response.data;
    final data = body is Map ? body['data'] : null;
    if (data is! Map) throw const FormatException('Réponse API invalide.');
    return ContentItem.fromJson(Map<String, dynamic>.from(data), type);
  }

  Future<void> favorite(String type, int id) async {
    await api.post<dynamic>(
      '/favorites/toggle',
      data: {'content_type': type, 'content_id': id},
    );
  }

  Future<void> markNotificationRead(int id) async {
    await api.put<dynamic>('/notifications/$id/read');
  }
}

/// Convenient type-safe catalog facade used by feature screens.
class CatalogRepository extends ContentRepository {
  CatalogRepository(super.api);
  Future<List<ContentItem>> destinations({String? search}) =>
      fetch('/destinations', 'destination', limit: 50, search: search);
  Future<List<ContentItem>> touristSites({String? search}) =>
      fetch('/tourist-sites', 'tourist_site', limit: 50, search: search);
  Future<List<ContentItem>> regions({String? search}) =>
      fetch('/regions', 'region', limit: 50, search: search);
  Future<List<ContentItem>> activities({String? search}) =>
      fetch('/activities', 'activity', limit: 50, search: search);
  Future<List<ContentItem>> heritage({String? search}) =>
      fetch('/heritage', 'heritage', limit: 50, search: search);
  Future<List<ContentItem>> news({String? search}) =>
      fetch('/news', 'news', limit: 50, search: search);
  Future<List<ContentItem>> events({String? search}) =>
      fetch('/events', 'event', limit: 50, search: search);
  Future<List<ContentItem>> galleries({String? search}) =>
      fetch('/galleries', 'gallery', limit: 50, search: search);
}

class CategoryRepository extends ResourceRepository {
  CategoryRepository(super.api);
  Future<List<ContentItem>> categories({String? module}) => list(
    '/categories',
    'category',
    filters: {if (module != null) 'module': module},
  );
}

class PageRepository {
  final ApiClient api;
  PageRepository(this.api);
  Future<Map<String, dynamic>> bySlug(String slug) async {
    final response = await api.get<dynamic>('/pages/$slug');
    final body = response.data;
    final data = body is Map ? body['data'] : null;
    return data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};
  }
}

class CarouselRepository {
  final ApiClient api;
  CarouselRepository(this.api);
  Future<Map<String, dynamic>> bySlug(String slug) async {
    final response = await api.get<dynamic>('/carousels/$slug');
    final body = response.data;
    final data = body is Map ? body['data'] : null;
    return data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};
  }
}

class MediaRepository {
  final ApiClient api;
  MediaRepository(this.api);
  Future<dynamic> upload(String path, {String fieldName = 'file'}) =>
      api.uploadFile<dynamic>(
        '/media/upload',
        filePath: path,
        fieldName: fieldName,
      );
  Future<dynamic> list({int page = 1}) => api.get<dynamic>(
    '/media',
    queryParameters: {'page': page, 'per_page': 30},
  );
}

class FavoriteRepository extends ResourceRepository {
  FavoriteRepository(super.api);
  Future<dynamic> all({int page = 1}) =>
      api.get<dynamic>('/favorites', queryParameters: {'page': page});
}

class NotificationRepository extends ResourceRepository {
  NotificationRepository(super.api);
  Future<dynamic> all({int page = 1}) =>
      api.get<dynamic>('/notifications', queryParameters: {'page': page});
  Future<void> markAllRead() async {
    await api.put<dynamic>('/notifications/read-all');
  }
}

class UserRepository extends ResourceRepository {
  UserRepository(super.api);
  Future<Map<String, dynamic>> profile() async {
    final response = await api.get<dynamic>('/profile');
    final body = response.data;
    final data = body is Map ? body['data'] : null;
    return data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};
  }

  Future<void> updateProfile(Map<String, dynamic> data) async {
    await api.put<dynamic>('/profile', data: data);
  }
}

class SearchRepository extends ContentRepository {
  SearchRepository(super.api);
}
