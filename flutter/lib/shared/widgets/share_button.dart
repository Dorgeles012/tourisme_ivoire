import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';

class ShareButton extends StatelessWidget {
  final String title;
  final String url;
  const ShareButton({super.key, required this.title, required this.url});
  @override
  Widget build(BuildContext context) => IconButton(
    tooltip: 'Partager',
    icon: const Icon(Icons.share_outlined),
    onPressed: () => Share.share('$title\n$url', subject: title),
  );
}
