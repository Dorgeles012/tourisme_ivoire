import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class TouristSitesScreen extends StatelessWidget {
  const TouristSitesScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Sites touristiques', endpoint: '/tourist-sites', type: 'tourist_site');
}
