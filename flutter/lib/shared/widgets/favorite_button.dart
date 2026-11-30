import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/data/repositories/resource_repository.dart';

class FavoriteButton extends StatefulWidget {
  final String contentType;
  final int contentId;
  final bool initiallyFavorite;
  const FavoriteButton({
    super.key,
    required this.contentType,
    required this.contentId,
    this.initiallyFavorite = false,
  });
  @override
  State<FavoriteButton> createState() => _FavoriteButtonState();
}

class _FavoriteButtonState extends State<FavoriteButton> {
  late bool favorite = widget.initiallyFavorite;
  bool busy = false;
  @override
  Widget build(BuildContext context) => IconButton(
    tooltip: favorite ? 'Retirer des favoris' : 'Ajouter aux favoris',
    onPressed: busy
        ? null
        : () async {
            setState(() => busy = true);
            try {
              final api = ApiClient(
                secureStorage: SecureStorage(),
                networkInfo: NetworkInfoImpl(),
              );
              await ResourceRepository(api)
                  .favorite(widget.contentType, widget.contentId);
              if (mounted) setState(() => favorite = !favorite);
            } catch (_) {
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Connectez-vous pour gérer vos favoris.'),
                  ),
                );
              }
            } finally {
              if (mounted) setState(() => busy = false);
            }
          },
    icon: Icon(
      favorite ? Icons.favorite : Icons.favorite_border,
      color: favorite ? Colors.red : null,
    ),
  );
}
