import 'package:cached_network_image/cached_network_image.dart';
import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/config/app_config.dart';

class CachedImage extends StatelessWidget {
  final String path;
  final double? height;
  final double? width;
  final BoxFit fit;
  const CachedImage({super.key, required this.path, this.height, this.width, this.fit = BoxFit.cover});

  String get resolvedUrl {
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    return '${AppConfig.mediaBaseUrl}/${path.replaceFirst(RegExp(r'^/+'), '')}';
  }

  @override
  Widget build(BuildContext context) => CachedNetworkImage(
        imageUrl: resolvedUrl,
        height: height,
        width: width,
        fit: fit,
        placeholder: (_, __) => Container(height: height, width: width, color: Colors.black12),
        errorWidget: (_, __, ___) => Container(height: height, width: width, color: Colors.black12, child: const Icon(Icons.image_not_supported_outlined)),
      );
}
