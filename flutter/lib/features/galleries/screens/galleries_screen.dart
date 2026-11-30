import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class GalleriesScreen extends StatelessWidget {
  const GalleriesScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Galeries', endpoint: '/galleries', type: 'gallery');
}
