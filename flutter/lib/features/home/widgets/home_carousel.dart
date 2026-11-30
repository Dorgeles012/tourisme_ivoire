import 'package:carousel_slider/carousel_slider.dart';
import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/widgets/cached_image.dart';
import 'package:tourisme_ivoire/data/repositories/resource_repository.dart';
import 'package:url_launcher/url_launcher.dart';

class HomeCarousel extends StatefulWidget {
  const HomeCarousel({super.key});
  @override
  State<HomeCarousel> createState() => _HomeCarouselState();
}

class _HomeCarouselState extends State<HomeCarousel> {
  static const _slug = String.fromEnvironment(
    'HOME_CAROUSEL_SLUG',
    defaultValue: 'accueil',
  );
  late final Future<Map<String, dynamic>> _carousel = _load();
  Future<Map<String, dynamic>> _load() async {
    final api = ApiClient(
      secureStorage: SecureStorage(),
      networkInfo: NetworkInfoImpl(),
    );
    return CarouselRepository(api).bySlug(_slug);
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: _carousel,
    builder: (context, snapshot) {
      final rawSlides = snapshot.data?['slides'];
      final slides = rawSlides is List
          ? rawSlides.whereType<Map>().toList()
          : const <Map>[];
      if (slides.isEmpty) return const _WelcomeFallback();
      final autoplay =
          snapshot.data?['autoplay'] == true ||
          snapshot.data?['autoplay'] == 1 ||
          snapshot.data?['autoplay'] == '1';
      final duration =
          int.tryParse('${snapshot.data?['transition_duration'] ?? 5000}') ??
          5000;
      return Padding(
        padding: const EdgeInsets.only(top: 12, bottom: 16),
        child: CarouselSlider.builder(
          itemCount: slides.length,
          itemBuilder: (context, index, realIndex) =>
              _SlideCard(slide: slides[index]),
          options: CarouselOptions(
            height: 300,
            viewportFraction: .9,
            enlargeCenterPage: slides.length > 1,
            autoPlay: autoplay && slides.length > 1,
            autoPlayInterval: Duration(
              milliseconds: duration.clamp(2500, 15000).toInt(),
            ),
          ),
        ),
      );
    },
  );
}

class _SlideCard extends StatelessWidget {
  final Map slide;
  const _SlideCard({required this.slide});

  @override
  Widget build(BuildContext context) {
    final image = '${slide['image'] ?? ''}';
    final title = '${slide['title'] ?? ''}';
    final subtitle = '${slide['subtitle'] ?? slide['description'] ?? ''}';
    final buttonText = '${slide['button_text'] ?? ''}';
    final link = '${slide['button_link'] ?? ''}';
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 5),
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(24),
        color: const Color(0xFF0B3D2E),
      ),
      child: Stack(
        fit: StackFit.expand,
        children: [
          if (image.isNotEmpty) CachedImage(path: image),
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  Colors.black.withValues(alpha: .05),
                  Colors.black.withValues(alpha: .82),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(22),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.end,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (title.isNotEmpty)
                  Text(
                    title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                if (subtitle.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    subtitle,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.bodyMedium
                        ?.copyWith(color: Colors.white),
                  ),
                ],
                if (buttonText.isNotEmpty && link.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  FilledButton.tonal(
                    onPressed: () => _open(link),
                    child: Text(buttonText),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _open(String link) async {
    final uri = Uri.tryParse(link);
    final resolved =
        uri != null && (uri.scheme == 'http' || uri.scheme == 'https')
        ? uri
        : Uri.parse(
            '${AppConfig.webBaseUrl}/${link.replaceFirst(RegExp(r'^/+'), '')}',
          );
    await launchUrl(resolved, mode: LaunchMode.externalApplication);
  }
}

class _WelcomeFallback extends StatelessWidget {
  const _WelcomeFallback();
  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.fromLTRB(16, 12, 16, 20),
    padding: const EdgeInsets.all(24),
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(22),
      gradient: const LinearGradient(
        colors: [Color(0xFF0B3D2E), Color(0xFF27AE60)],
      ),
    ),
    child: const Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Explorez la Cote d\'Ivoire',
          style: TextStyle(
            color: Colors.white,
            fontSize: 26,
            fontWeight: FontWeight.bold,
          ),
        ),
        SizedBox(height: 8),
        Text(
          'Decouvrez les destinations, le patrimoine et les experiences publies.',
          style: TextStyle(color: Colors.white70),
        ),
      ],
    ),
  );
}
