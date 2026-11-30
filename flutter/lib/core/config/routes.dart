import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/features/auth/screens/forgot_password_screen.dart';
import 'package:tourisme_ivoire/features/auth/screens/login_screen.dart';
import 'package:tourisme_ivoire/features/auth/screens/register_screen.dart';
import 'package:tourisme_ivoire/features/auth/screens/reset_password_screen.dart';
import 'package:tourisme_ivoire/features/content/screens/content_detail_screen.dart';
import 'package:tourisme_ivoire/features/discover/screens/discover_screen.dart';
import 'package:tourisme_ivoire/features/home/screens/home_screen.dart';
import 'package:tourisme_ivoire/features/profile/screens/account_screen.dart';
import 'package:tourisme_ivoire/features/profile/screens/edit_profile_screen.dart';
import 'package:tourisme_ivoire/features/search/screens/search_screen.dart';
import 'package:tourisme_ivoire/features/destinations/screens/destinations_screen.dart';
import 'package:tourisme_ivoire/features/tourist_sites/screens/tourist_sites_screen.dart';
import 'package:tourisme_ivoire/features/regions/screens/regions_screen.dart';
import 'package:tourisme_ivoire/features/categories/screens/categories_screen.dart';
import 'package:tourisme_ivoire/features/activities/screens/activities_screen.dart';
import 'package:tourisme_ivoire/features/heritage/screens/heritage_screen.dart';
import 'package:tourisme_ivoire/features/news/screens/news_screen.dart';
import 'package:tourisme_ivoire/features/events/screens/events_screen.dart';
import 'package:tourisme_ivoire/features/galleries/screens/galleries_screen.dart';
import 'package:tourisme_ivoire/features/favorites/screens/favorites_screen.dart';
import 'package:tourisme_ivoire/features/notifications/screens/notifications_screen.dart';
import 'package:tourisme_ivoire/shared/widgets/image_gallery_viewer.dart';
import 'package:tourisme_ivoire/shared/widgets/map_widget.dart';
import 'package:tourisme_ivoire/data/providers/engagement_providers.dart';
import 'package:provider/provider.dart';

class AppRoutes {
  AppRoutes._();

  static const initialRoute = home;
  static const splash = '/';
  static const onboarding = '/onboarding';
  static const mainShell = '/main';
  static const login = '/auth/login';
  static const register = '/auth/register';
  static const forgotPassword = '/auth/forgot-password';
  static const resetPassword = '/auth/reset-password';
  static const home = '/home';
  static const search = '/search';
  static const map = '/map';
  static const destinations = '/destinations';
  static const destinationDetail = '/destinations/detail';
  static const touristSites = '/tourist-sites';
  static const touristSiteDetail = '/tourist-sites/detail';
  static const regions = '/regions';
  static const regionDetail = '/regions/detail';
  static const categories = '/categories';
  static const categoryDetail = '/categories/detail';
  static const activities = '/activities';
  static const activityDetail = '/activities/detail';
  static const events = '/events';
  static const eventDetail = '/events/detail';
  static const heritage = '/heritage';
  static const heritageDetail = '/heritage/detail';
  static const galleries = '/galleries';
  static const galleryDetail = '/galleries/detail';
  static const photoViewer = '/galleries/photo-viewer';
  static const news = '/news';
  static const newsDetail = '/news/detail';
  static const favorites = '/favorites';
  static const notifications = '/notifications';
  static const profile = '/profile';
  static const editProfile = '/profile/edit';
  static const settings = '/settings';

  static final Map<String, WidgetBuilder> _customBuilders = {};
  static void registerRoute(String name, WidgetBuilder builder) =>
      _customBuilders[name] = builder;
  static void registerRoutes(Map<String, WidgetBuilder> routes) =>
      _customBuilders.addAll(routes);

  static String routeForType(String type) => switch (type) {
    'destination' => destinations,
    'tourist_site' => touristSites,
    'region' => regions,
    'category' => categories,
    'activity' => activities,
    'heritage' => heritage,
    'news' => news,
    'event' => events,
    'gallery' => galleries,
    _ => search,
  };

  static Route<dynamic> generateRoute(RouteSettings settings) {
    final name = settings.name ?? initialRoute;
    final custom = _customBuilders[name];
    if (custom != null) {
      return MaterialPageRoute(builder: custom, settings: settings);
    }
    final args = settings.arguments;
    final Widget page = switch (name) {
      splash || home || mainShell => const HomeScreen(),
      onboarding => const DiscoverScreen(),
      login => const LoginScreen(),
      register => const RegisterScreen(),
      forgotPassword => const ForgotPasswordScreen(),
      resetPassword => ResetPasswordScreen(token: args is String ? args : null),
      search => const SearchScreen(),
      destinations => const DestinationsScreen(),
      touristSites => const TouristSitesScreen(),
      regions => const RegionsScreen(),
      categories => const CategoriesScreen(),
      activities => const ActivitiesScreen(),
      heritage => const HeritageScreen(),
      news => const NewsScreen(),
      events => const EventsScreen(),
      galleries => const GalleriesScreen(),
      destinationDetail ||
      touristSiteDetail ||
      regionDetail ||
      categoryDetail ||
      activityDetail ||
      eventDetail ||
      heritageDetail ||
      galleryDetail ||
      newsDetail =>
        args is ContentItem
            ? ContentDetailScreen(item: args)
            : const _RouteMessage(
                message: 'Ouvrez une fiche depuis la liste des contenus.',
              ),
      favorites => const FavoritesScreen(),
      notifications => const NotificationsScreen(),
      profile => const AccountScreen(section: 'Profil'),
      editProfile =>
        args is Map
            ? EditProfileScreen(user: Map<String, dynamic>.from(args))
            : const AccountScreen(section: 'Profil'),
      photoViewer => _photoViewer(args),
      map => _map(args),
      AppRoutes.settings => const _SettingsScreen(),
      _ => const _RouteMessage(message: 'Cette page est introuvable.'),
    };
    return MaterialPageRoute<void>(settings: settings, builder: (_) => page);
  }

  static Widget _photoViewer(Object? args) {
    if (args is List<String> && args.isNotEmpty) {
      return ImageGalleryViewer(images: args);
    }
    if (args is Map && args['images'] is List) {
      final images = (args['images'] as List).map((value) => '$value').toList();
      final index = int.tryParse('${args['index'] ?? 0}') ?? 0;
      if (images.isNotEmpty) {
        return ImageGalleryViewer(images: images, initialIndex: index);
      }
    }
    return const _RouteMessage(message: 'Aucune image à afficher.');
  }

  static Widget _map(Object? args) {
    if (args is ContentItem) {
      final lat = double.tryParse('${args.data['latitude']}');
      final lng = double.tryParse('${args.data['longitude']}');
      if (lat != null &&
          lng != null &&
          lat >= -90 &&
          lat <= 90 &&
          lng >= -180 &&
          lng <= 180) {
        return Scaffold(
          appBar: AppBar(title: Text(args.title)),
          body: MapWidget(latitude: lat, longitude: lng, title: args.title),
        );
      }
    }
    if (args is Map) {
      final lat = double.tryParse('${args['latitude']}');
      final lng = double.tryParse('${args['longitude']}');
      if (lat != null &&
          lng != null &&
          lat >= -90 &&
          lat <= 90 &&
          lng >= -180 &&
          lng <= 180) {
        return Scaffold(
          appBar: AppBar(title: Text('${args['title'] ?? 'Carte'}')),
          body: MapWidget(
            latitude: lat,
            longitude: lng,
            title: '${args['title'] ?? ''}',
          ),
        );
      }
    }
    return const _RouteMessage(
      message: 'Les coordonnées de ce lieu ne sont pas disponibles.',
    );
  }
}

class _RouteMessage extends StatelessWidget {
  final String message;
  const _RouteMessage({required this.message});
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Tourisme Ivoire')),
    body: Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Text(message, textAlign: TextAlign.center),
      ),
    ),
  );
}

class _SettingsScreen extends StatelessWidget {
  const _SettingsScreen();
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Paramètres')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Consumer<ThemeProvider>(
          builder: (context, theme, _) => SwitchListTile(
            secondary: const Icon(Icons.palette_outlined),
            title: const Text('Mode sombre'),
            value: theme.mode == ThemeMode.dark,
            onChanged: (enabled) =>
                theme.setMode(enabled ? ThemeMode.dark : ThemeMode.light),
          ),
        ),
        const ListTile(
          leading: Icon(Icons.info_outline),
          title: Text('À propos'),
          subtitle: Text(
            'Tourisme Ivoire — découvrez les destinations publiées.',
          ),
        ),
      ],
    ),
  );
}
