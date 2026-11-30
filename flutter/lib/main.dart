import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/config/routes.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/theme/app_theme.dart';
import 'package:tourisme_ivoire/data/providers/home_provider.dart';
import 'package:tourisme_ivoire/data/providers/engagement_providers.dart';
import 'package:tourisme_ivoire/data/repositories/auth_repository.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';
import 'package:tourisme_ivoire/data/repositories/resource_repository.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final api = ApiClient(
    secureStorage: SecureStorage(),
    networkInfo: NetworkInfoImpl(),
  );
  runApp(TourismeIvoireApp(api: api));
}

class TourismeIvoireApp extends StatelessWidget {
  final ApiClient api;
  const TourismeIvoireApp({super.key, required this.api});

  @override
  Widget build(BuildContext context) => MultiProvider(
    providers: [
      ChangeNotifierProvider(
        create: (_) => HomeProvider(ContentRepository(api)),
      ),
      ChangeNotifierProvider(create: (_) => ThemeProvider()),
      ChangeNotifierProvider(
        create: (_) =>
            AuthProvider(AuthRepository(api, SecureStorage()), SecureStorage()),
      ),
      ChangeNotifierProvider(
        create: (_) => ConnectivityProvider(NetworkInfoImpl()),
      ),
      ChangeNotifierProvider(
        create: (_) => FavoritesProvider(FavoriteRepository(api)),
      ),
      ChangeNotifierProvider(
        create: (_) => NotificationsProvider(NotificationRepository(api)),
      ),
    ],
    child: Consumer<ThemeProvider>(
      builder: (context, theme, _) => MaterialApp(
        title: 'Tourisme Ivoire',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light,
        darkTheme: AppTheme.dark,
        themeMode: theme.mode,
        initialRoute: AppRoutes.initialRoute,
        onGenerateRoute: AppRoutes.generateRoute,
      ),
    ),
  );
}
