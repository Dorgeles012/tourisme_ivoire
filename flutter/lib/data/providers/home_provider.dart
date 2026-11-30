import 'package:flutter/foundation.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';

class HomeProvider extends ChangeNotifier {
  final ContentRepository repository;
  HomeProvider(this.repository);

  bool isLoading = false;
  String? error;
  final Map<String, List<ContentItem>> content = {};

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final results = await Future.wait(ContentRepository.sections.map((section) =>
          repository.fetch(section.endpoint, section.type)));
      for (var i = 0; i < results.length; i++) {
        content[ContentRepository.sections[i].type] = results[i];
      }
    } catch (e) {
      error = 'Impossible de charger le contenu. Vérifiez la connexion puis réessayez.';
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }
}
