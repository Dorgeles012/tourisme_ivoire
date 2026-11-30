import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:tourisme_ivoire/core/widgets/empty_widget.dart';
import 'package:tourisme_ivoire/core/widgets/error_widget.dart' as app;
import 'package:tourisme_ivoire/core/widgets/loading_widget.dart';
import 'package:tourisme_ivoire/data/providers/home_provider.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';
import 'package:tourisme_ivoire/features/home/widgets/section_header.dart';
import 'package:tourisme_ivoire/features/search/screens/search_screen.dart';
import 'package:tourisme_ivoire/features/discover/screens/discover_screen.dart';
import 'package:tourisme_ivoire/features/home/widgets/home_carousel.dart';
import 'package:tourisme_ivoire/core/config/routes.dart';
import 'package:tourisme_ivoire/shared/widgets/content_card.dart';
import 'package:tourisme_ivoire/shared/widgets/bottom_nav_bar.dart';
import 'package:tourisme_ivoire/features/profile/screens/account_screen.dart';
import 'package:tourisme_ivoire/data/providers/engagement_providers.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _selectedTab = 0;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => context.read<HomeProvider>().load(),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Tourisme Ivoire'),
      actions: [
        IconButton(
          tooltip: 'Rechercher',
          onPressed: () => Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const SearchScreen()),
          ),
          icon: const Icon(Icons.search),
        ),
        IconButton(
          tooltip: 'Changer de thème',
          onPressed: () => context.read<ThemeProvider>().toggle(),
          icon: const Icon(Icons.dark_mode_outlined),
        ),
        IconButton(
          tooltip: 'Notifications',
          onPressed: () =>
              Navigator.pushNamed(context, AppRoutes.notifications),
          icon: const Icon(Icons.notifications_outlined),
        ),
      ],
    ),
    body: Consumer<HomeProvider>(
      builder: (context, provider, _) {
        if (provider.isLoading && provider.content.isEmpty) {
          return const LoadingWidget(message: 'Chargement des découvertes…');
        }
        if (provider.error != null && provider.content.isEmpty) {
          return app.AppErrorWidget(
            message: provider.error!,
            onRetry: provider.load,
          );
        }
        final sections = ContentRepository.sections
            .where((s) => (provider.content[s.type] ?? []).isNotEmpty)
            .toList();
        if (sections.isEmpty) {
          return RefreshIndicator(
            onRefresh: provider.load,
            child: ListView(
              children: const [
                SizedBox(
                  height: 240,
                  child: EmptyWidget(
                    message: 'Les contenus publiés apparaîtront ici.',
                  ),
                ),
              ],
            ),
          );
        }
        return RefreshIndicator(
          onRefresh: provider.load,
          child: ListView(
            padding: const EdgeInsets.only(bottom: 30),
            children: [
              const HomeCarousel(),
              for (final section in sections)
                Column(
                  children: [
                    SectionHeader(
                      title: section.title,
                      onSeeAll: () => Navigator.pushNamed(
                        context,
                        AppRoutes.routeForType(section.type),
                      ),
                    ),
                    SizedBox(
                      height: 245,
                      child: ListView.separated(
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        scrollDirection: Axis.horizontal,
                        itemCount: provider.content[section.type]!.length,
                        separatorBuilder: (_, __) => const SizedBox(width: 12),
                        itemBuilder: (_, i) => SizedBox(
                          width: 250,
                          child: ContentCard(
                            item: provider.content[section.type]![i],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
            ],
          ),
        );
      },
    ),
    bottomNavigationBar: BottomNavBar(
      selectedIndex: _selectedTab,
      onSelected: (index) {
        setState(() => _selectedTab = index);
        if (index == 1) {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const DiscoverScreen()),
          );
        }
        if (index == 2) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => const AccountScreen(section: 'Favoris'),
            ),
          );
        }
        if (index == 3) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => const AccountScreen(section: 'Profil'),
            ),
          );
        }
      },
    ),
  );
}
