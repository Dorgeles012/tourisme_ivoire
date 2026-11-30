import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class DestinationsScreen extends StatelessWidget {
  const DestinationsScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Destinations', endpoint: '/destinations', type: 'destination');
}
