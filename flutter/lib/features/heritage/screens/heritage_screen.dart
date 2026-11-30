import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/content/screens/content_list_screen.dart';

class HeritageScreen extends StatelessWidget {
  const HeritageScreen({super.key});
  @override
  Widget build(BuildContext context) => const ContentListScreen(
    title: 'Patrimoine', endpoint: '/heritage', type: 'heritage');
}
