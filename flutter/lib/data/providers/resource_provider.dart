import 'package:flutter/foundation.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/data/repositories/resource_repository.dart';

class ResourceProvider extends ChangeNotifier {
  final ResourceRepository repository;
  ResourceProvider(this.repository);
  bool loading = false;
  String? error;
  List<ContentItem> items = const [];

  Future<void> load(String endpoint, String type, {String? search}) async {
    loading = true;
    error = null;
    notifyListeners();
    try {
      items = await repository.list(
        endpoint,
        type,
        filters: {if (search != null && search.isNotEmpty) 'search': search},
      );
    } catch (_) {
      error = 'Impossible de charger ces données. Vérifiez votre connexion.';
    } finally {
      loading = false;
      notifyListeners();
    }
  }
}
