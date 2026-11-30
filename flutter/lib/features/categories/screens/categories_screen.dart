import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class CategoriesScreen extends StatelessWidget {
  const CategoriesScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Catégories', endpoint: '/categories', type: 'category');
}
