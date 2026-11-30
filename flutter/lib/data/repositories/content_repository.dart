import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/api/api_endpoints.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';

class ContentRepository {
  final ApiClient _api;
  ContentRepository(this._api);

  static const sections =
      <({String title, String endpoint, String type, bool hasStatus})>[
        (
          title: 'Destinations',
          endpoint: ApiEndpoints.destinations,
          type: 'destination',
          hasStatus: true,
        ),
        (
          title: 'Sites touristiques',
          endpoint: ApiEndpoints.touristSites,
          type: 'tourist_site',
          hasStatus: true,
        ),
        (
          title: 'Régions',
          endpoint: ApiEndpoints.regions,
          type: 'region',
          hasStatus: false,
        ),
        (
          title: 'Activités',
          endpoint: ApiEndpoints.activities,
          type: 'activity',
          hasStatus: true,
        ),
        (
          title: 'Patrimoine',
          endpoint: ApiEndpoints.heritage,
          type: 'heritage',
          hasStatus: true,
        ),
        (
          title: 'Actualités',
          endpoint: ApiEndpoints.news,
          type: 'news',
          hasStatus: true,
        ),
        (
          title: 'Événements',
          endpoint: ApiEndpoints.events,
          type: 'event',
          hasStatus: true,
        ),
        (
          title: 'Galeries',
          endpoint: ApiEndpoints.galleries,
          type: 'gallery',
          hasStatus: false,
        ),
        (
          title: 'Categories',
          endpoint: ApiEndpoints.categories,
          type: 'category',
          hasStatus: false,
        ),
      ];

  Future<List<ContentItem>> fetch(
    String endpoint,
    String type, {
    int limit = 6,
    int page = 1,
    String? search,
    int? regionId,
  }) async {
    final section = sections.where((s) => s.type == type).firstOrNull;
    final query = <String, dynamic>{
      'per_page': limit,
      'page': page,
      if (search != null && search.isNotEmpty) 'search': search,
      if (regionId != null) 'region_id': regionId,
    };
    if (section?.hasStatus ?? true) query['status'] = 'published';
    final response = await _api.get<dynamic>(endpoint, queryParameters: query);
    final envelope = _map(response.data);
    final raw = envelope['data'];
    if (raw is! List) return const [];
    return raw
        .whereType<Map>()
        .map(
          (row) => ContentItem.fromJson(Map<String, dynamic>.from(row), type),
        )
        .toList();
  }

  Future<List<ContentItem>> search(String query) async {
    if (query.trim().isEmpty) return const [];
    final response = await _api.get<dynamic>(
      ApiEndpoints.search,
      queryParameters: {'q': query.trim(), 'type': 'all'},
    );
    final envelope = _map(response.data);
    final rows = (envelope['data'] as Map?)?['results'];
    if (rows is! List) return const [];
    return rows.whereType<Map>().map((row) {
      final data = Map<String, dynamic>.from(row);
      return ContentItem.fromJson(
        data,
        (data['_type'] ?? 'destination').toString(),
      );
    }).toList();
  }

  Map<String, dynamic> _map(dynamic value) =>
      value is Map<String, dynamic> ? value : <String, dynamic>{};
}

extension _FirstOrNull<T> on Iterable<T> {
  T? get firstOrNull => isEmpty ? null : first;
}
