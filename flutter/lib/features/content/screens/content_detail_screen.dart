import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';
import 'package:tourisme_ivoire/core/widgets/cached_image.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/shared/widgets/favorite_button.dart';
import 'package:tourisme_ivoire/shared/widgets/map_widget.dart';
import 'package:tourisme_ivoire/shared/widgets/share_button.dart';
import 'package:tourisme_ivoire/shared/widgets/image_gallery_viewer.dart';

class ContentDetailScreen extends StatelessWidget {
  final ContentItem item;
  const ContentDetailScreen({super.key, required this.item});

  double? _coordinate(String key) {
    final value = item.data[key];
    if (value is num) return value.toDouble();
    return double.tryParse('$value');
  }

  String? _publicPath() {
    const paths = {
      'destination': 'destinations',
      'tourist_site': 'sites-touristiques',
      'region': 'regions',
      'activity': 'activites',
      'heritage': 'patrimoine',
      'news': 'actualites',
      'event': 'evenements',
      'gallery': 'galeries',
    };
    final route = paths[item.type];
    if (route == null || item.slug.isEmpty) return null;
    return '${AppConfig.webBaseUrl}/$route/${Uri.encodeComponent(item.slug)}';
  }

  @override
  Widget build(BuildContext context) {
    final latitude = _coordinate('latitude');
    final longitude = _coordinate('longitude');
    final hasMap =
        latitude != null &&
        longitude != null &&
        latitude >= -90 &&
        latitude <= 90 &&
        longitude >= -180 &&
        longitude <= 180;
    final description = (item.data['description'] ?? item.description)
        .toString();
    final address = (item.data['address'] ?? item.data['location'] ?? '')
        .toString();
    final tags = item.data['categories'];
    final galleryRaw = item.data['images'] ?? item.data['gallery_images'];
    final gallery = galleryRaw is List
        ? galleryRaw
              .map(
                (entry) => entry is Map
                    ? '${entry['url'] ?? entry['path'] ?? entry['image'] ?? ''}'
                    : '$entry',
              )
              .where((path) => path.isNotEmpty)
              .toList()
        : <String>[];

    return Scaffold(
      appBar: AppBar(
        title: Text(item.title, maxLines: 1, overflow: TextOverflow.ellipsis),
        actions: [
          if (item.id != null &&
              item.type != 'region' &&
              item.type != 'category')
            FavoriteButton(contentType: item.type, contentId: item.id!),
          if (_publicPath() != null)
            ShareButton(title: item.title, url: _publicPath()!),
        ],
      ),
      body: ListView(
        children: [
          if (item.image.isNotEmpty)
            Hero(
              tag: '${item.type}-${item.id ?? item.slug}',
              child: CachedImage(
                path: item.image,
                height: 300,
                width: double.infinity,
              ),
            ),
          Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (item.region.isNotEmpty)
                  Text(
                    item.region,
                    style: Theme.of(context).textTheme.labelLarge?.copyWith(
                      color: Theme.of(context).colorScheme.primary,
                    ),
                  ),
                if (gallery.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  Text(
                    'Galerie photos',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 100,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: gallery.length,
                      separatorBuilder: (_, __) => const SizedBox(width: 10),
                      itemBuilder: (context, index) => InkWell(
                        onTap: () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => ImageGalleryViewer(
                              images: gallery,
                              initialIndex: index,
                            ),
                          ),
                        ),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: CachedImage(
                            path: gallery[index],
                            width: 140,
                            height: 100,
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 8),
                Text(
                  item.title,
                  style: Theme.of(context).textTheme.headlineMedium
                      ?.copyWith(fontWeight: FontWeight.bold),
                ),
                if (item.description.isNotEmpty &&
                    item.description != description) ...[
                  const SizedBox(height: 12),
                  Text(
                    item.description,
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                ],
                if (address.isNotEmpty) ...[
                  const SizedBox(height: 20),
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.place_outlined),
                    title: const Text('Lieu'),
                    subtitle: Text(address),
                  ),
                ],
                if (item.data['start_date'] != null) ...[
                  const SizedBox(height: 8),
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.event_outlined),
                    title: const Text('Dates'),
                    subtitle: Text(
                      _dateRange(
                        item.data['start_date'],
                        item.data['end_date'],
                      ),
                    ),
                  ),
                ],
                if (item.data['pricing'] != null &&
                    '${item.data['pricing']}'.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.payments_outlined),
                    title: const Text('Tarifs'),
                    subtitle: Text('${item.data['pricing']}'),
                  ),
                ],
                if (tags is List && tags.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: tags
                        .map(
                          (tag) => Chip(
                            label: Text(
                              tag is Map ? '${tag['name'] ?? ''}' : '$tag',
                            ),
                          ),
                        )
                        .toList(),
                  ),
                ],
                if (description.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  Text(
                    'À propos',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 10),
                  Text(
                    description,
                    style: Theme.of(context).textTheme.bodyLarge
                        ?.copyWith(height: 1.6),
                  ),
                ],
                if (hasMap) ...[
                  const SizedBox(height: 24),
                  Text(
                    'Sur la carte',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 240,
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: MapWidget(
                        latitude: latitude,
                        longitude: longitude,
                        title: item.title,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  String _dateRange(dynamic start, dynamic end) {
    final startDate = DateTime.tryParse('$start');
    final endDate = end == null ? null : DateTime.tryParse('$end');
    if (startDate == null) return '$start';
    final startLabel =
        '${startDate.day.toString().padLeft(2, '0')}/${startDate.month.toString().padLeft(2, '0')}/${startDate.year}';
    if (endDate == null) return startLabel;
    final endLabel =
        '${endDate.day.toString().padLeft(2, '0')}/${endDate.month.toString().padLeft(2, '0')}/${endDate.year}';
    return '$startLabel — $endLabel';
  }
}
