import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/widgets/empty_widget.dart';
import 'package:tourisme_ivoire/core/widgets/loading_widget.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';
import 'package:tourisme_ivoire/shared/widgets/content_card.dart';

class SearchScreen extends StatefulWidget {
  const SearchScreen({super.key});
  @override
  State<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends State<SearchScreen> {
  late final ContentRepository repository;
  final controller = TextEditingController();
  Future<List<ContentItem>>? results;
  @override
  void initState() { super.initState(); repository=ContentRepository(ApiClient(secureStorage: SecureStorage(),networkInfo: NetworkInfoImpl())); }
  @override
  void dispose() { controller.dispose(); super.dispose(); }
  void search() { if(controller.text.trim().isEmpty)return; setState(()=>results=repository.search(controller.text)); }
  @override
  Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: const Text('Recherche')), body: Column(children: [
        Padding(padding: const EdgeInsets.all(16), child: TextField(controller: controller, textInputAction: TextInputAction.search, onSubmitted: (_) => search(), decoration: InputDecoration(hintText: 'Destination, activité, culture…', prefixIcon: const Icon(Icons.search), suffixIcon: IconButton(onPressed: search, icon: const Icon(Icons.arrow_forward))))),
        Expanded(child: results == null ? const EmptyWidget(message: 'Saisissez un terme pour rechercher dans les contenus publiés.') : FutureBuilder<List<ContentItem>>(future: results, builder: (context,snapshot){if(snapshot.connectionState==ConnectionState.waiting)return const LoadingWidget();final items=snapshot.data??const <ContentItem>[];if(items.isEmpty)return const EmptyWidget(message:'Aucun résultat.');return GridView.builder(padding:const EdgeInsets.all(14),gridDelegate:const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount:2,childAspectRatio:.72,crossAxisSpacing:12,mainAxisSpacing:12),itemCount:items.length,itemBuilder:(_,i)=>ContentCard(item:items[i]));})),
      ]));
}
