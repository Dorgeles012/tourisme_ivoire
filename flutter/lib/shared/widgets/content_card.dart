import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/widgets/cached_image.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/features/content/screens/content_detail_screen.dart';

class ContentCard extends StatelessWidget {
  final ContentItem item;
  const ContentCard({super.key, required this.item});

  @override
  Widget build(BuildContext context) => Card(
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ContentDetailScreen(item: item))),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(child: item.image.isEmpty ? Container(color: Theme.of(context).colorScheme.surfaceContainerHighest, child: const Center(child: Icon(Icons.landscape_outlined, size: 46))) : CachedImage(path: item.image, width: double.infinity)),
            Padding(padding: const EdgeInsets.fromLTRB(14, 10, 14, 12), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              if (item.region.isNotEmpty) Text(item.region, style: Theme.of(context).textTheme.labelSmall?.copyWith(color: Theme.of(context).colorScheme.primary)),
              Text(item.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold)),
              const SizedBox(height: 4),
              Text(item.description, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
            ])),
          ]),
        ),
      );
}
