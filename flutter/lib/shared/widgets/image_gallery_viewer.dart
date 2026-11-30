import 'package:material_ui/material_ui.dart';
import 'package:photo_view/photo_view.dart';
import 'package:photo_view/photo_view_gallery.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';

class ImageGalleryViewer extends StatelessWidget {
  final List<String> images;
  final int initialIndex;
  const ImageGalleryViewer({
    super.key,
    required this.images,
    this.initialIndex = 0,
  });
  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: Colors.black,
    appBar: AppBar(
      backgroundColor: Colors.black,
      foregroundColor: Colors.white,
      title: Text('${initialIndex + 1} / ${images.length}'),
    ),
    body: images.isEmpty
        ? const Center(
            child: Text('Aucune image.', style: TextStyle(color: Colors.white)),
          )
        : PhotoViewGallery.builder(
            pageController: PageController(
              initialPage: initialIndex.clamp(0, images.length - 1).toInt(),
            ),
            itemCount: images.length,
            builder: (_, index) => PhotoViewGalleryPageOptions(
              imageProvider: CachedNetworkImageProvider(
                _resolve(images[index]),
              ),
              minScale: PhotoViewComputedScale.contained,
              maxScale: PhotoViewComputedScale.covered * 3,
            ),
            backgroundDecoration: const BoxDecoration(color: Colors.black),
          ),
  );

  String _resolve(String path) {
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    return '${AppConfig.mediaBaseUrl}/${path.replaceFirst(RegExp(r'^/+'), '')}';
  }
}
