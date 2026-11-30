import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';
import 'package:tourisme_ivoire/features/search/screens/search_screen.dart';
import 'package:tourisme_ivoire/core/config/routes.dart';

class DiscoverScreen extends StatelessWidget {
  const DiscoverScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Decouvrir'),
      actions: [
        IconButton(
          tooltip: 'Recherche globale',
          icon: const Icon(Icons.search),
          onPressed: () => Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const SearchScreen()),
          ),
        ),
      ],
    ),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          'Explorez la Cote d\'Ivoire',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 6),
        Text(
          'Parcourez les lieux et experiences publies par l\'equipe tourisme.',
          style: Theme.of(context).textTheme.bodyMedium,
        ),
        const SizedBox(height: 20),
        for (final section in ContentRepository.sections)
          Card(
            child: ListTile(
              leading: CircleAvatar(child: Icon(_iconFor(section.type))),
              title: Text(section.title),
              subtitle: const Text('Voir les contenus disponibles'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.pushNamed(
                context,
                AppRoutes.routeForType(section.type),
              ),
            ),
          ),
      ],
    ),
  );

  IconData _iconFor(String type) => switch (type) {
    'destination' => Icons.location_city_outlined,
    'tourist_site' => Icons.place_outlined,
    'region' => Icons.public_outlined,
    'activity' => Icons.hiking_outlined,
    'heritage' => Icons.account_balance_outlined,
    'news' => Icons.newspaper_outlined,
    'event' => Icons.event_outlined,
    'gallery' => Icons.photo_library_outlined,
    'category' => Icons.category_outlined,
    _ => Icons.explore_outlined,
  };
}
