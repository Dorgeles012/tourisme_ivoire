import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/features/profile/screens/account_screen.dart';

class FavoritesScreen extends StatelessWidget {
  const FavoritesScreen({super.key});
  @override
  Widget build(BuildContext context) =>
      const AccountScreen(section: 'Favoris');
}
