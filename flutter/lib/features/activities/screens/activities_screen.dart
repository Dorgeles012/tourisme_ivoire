import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class ActivitiesScreen extends StatelessWidget {
  const ActivitiesScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Activités', endpoint: '/activities', type: 'activity');
}
