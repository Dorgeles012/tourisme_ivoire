import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/shared/widgets/content_card.dart';

class SectionList extends StatelessWidget {
  final List<ContentItem> items;
  const SectionList({super.key, required this.items});
  @override
  Widget build(BuildContext context) => ListView.separated(
    padding: const EdgeInsets.all(16),
    itemCount: items.length,
    separatorBuilder: (_, __) => const SizedBox(height: 12),
    itemBuilder: (_, index) =>
        SizedBox(height: 220, child: ContentCard(item: items[index])),
  );
}
