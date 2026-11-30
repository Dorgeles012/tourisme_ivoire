import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/widgets/empty_widget.dart';
import 'package:tourisme_ivoire/core/widgets/error_widget.dart' as app;
import 'package:tourisme_ivoire/core/widgets/loading_widget.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/data/repositories/content_repository.dart';
import 'package:tourisme_ivoire/shared/widgets/content_card.dart';

class ContentListScreen extends StatefulWidget {
  final String title;
  final String endpoint;
  final String type;
  const ContentListScreen({
    super.key,
    required this.title,
    required this.endpoint,
    required this.type,
  });

  @override
  State<ContentListScreen> createState() => _ContentListScreenState();
}

class _ContentListScreenState extends State<ContentListScreen> {
  static const _pageSize = 20;
  late final ContentRepository _repository;
  final _search = TextEditingController();
  final List<ContentItem> _items = [];
  final List<ContentItem> _regions = [];
  int _page = 0;
  bool _loading = true;
  bool _loadingMore = false;
  bool _hasMore = true;
  String? _error;
  int? _regionId;
  bool get _canFilterByRegion => const {
    'destination',
    'tourist_site',
    'activity',
    'heritage',
    'event',
  }.contains(widget.type);

  @override
  void initState() {
    super.initState();
    _repository = ContentRepository(
      ApiClient(secureStorage: SecureStorage(), networkInfo: NetworkInfoImpl()),
    );
    if (_canFilterByRegion) _loadRegions();
    _load(reset: true);
  }

  Future<void> _loadRegions() async {
    try {
      final values = await _repository.fetch('/regions', 'region', limit: 100);
      if (mounted) setState(() => _regions.addAll(values));
    } catch (_) {
      // Keep the region filter optional when no regions are available.
    }
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load({bool reset = false}) async {
    if (_loadingMore || (_loading && !reset)) return;
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
        _page = 0;
        _hasMore = true;
        _items.clear();
      });
    } else {
      setState(() => _loadingMore = true);
    }
    final nextPage = reset ? 1 : _page + 1;
    try {
      var result = await _repository.fetch(
        widget.endpoint,
        widget.type,
        limit: _pageSize,
        page: nextPage,
        search: _search.text.trim(),
        regionId: _regionId,
      );
      if (widget.type == 'category' && _search.text.trim().isNotEmpty) {
        final term = _search.text.trim().toLowerCase();
        result = result
            .where((item) => item.title.toLowerCase().contains(term))
            .toList();
      }
      if (!mounted) return;
      setState(() {
        _items.addAll(result);
        _page = nextPage;
        _hasMore = widget.type != 'category' && result.length == _pageSize;
        _loading = false;
        _loadingMore = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Impossible de charger cette liste.';
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(widget.title)),
    body: Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            onSubmitted: (_) => _load(reset: true),
            decoration: InputDecoration(
              hintText: 'Rechercher dans ${widget.title.toLowerCase()}…',
              prefixIcon: const Icon(Icons.search),
              suffixIcon: IconButton(
                onPressed: () => _load(reset: true),
                icon: const Icon(Icons.arrow_forward),
              ),
            ),
          ),
        ),
        if (_canFilterByRegion && _regions.isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: DropdownButtonFormField<int?>(
              initialValue: _regionId,
              decoration: const InputDecoration(
                labelText: 'Filtrer par région',
                prefixIcon: Icon(Icons.public_outlined),
              ),
              items: [
                const DropdownMenuItem<int?>(
                  value: null,
                  child: Text('Toutes les régions'),
                ),
                for (final region in _regions)
                  if (region.id != null)
                    DropdownMenuItem<int?>(
                      value: region.id,
                      child: Text(region.title),
                    ),
              ],
              onChanged: (value) {
                setState(() => _regionId = value);
                _load(reset: true);
              },
            ),
          ),
        Expanded(child: _buildResults()),
      ],
    ),
  );

  Widget _buildResults() {
    if (_loading && _items.isEmpty) return const LoadingWidget();
    if (_error != null && _items.isEmpty) {
      return app.AppErrorWidget(
        message: _error!,
        onRetry: () => _load(reset: true),
      );
    }
    if (_items.isEmpty) {
      return const EmptyWidget(
        message: 'Aucun contenu publié ne correspond à cette recherche.',
      );
    }
    return RefreshIndicator(
      onRefresh: () => _load(reset: true),
      child: GridView.builder(
        padding: const EdgeInsets.all(14),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          childAspectRatio: .72,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
        ),
        itemCount: _items.length + (_hasMore ? 1 : 0),
        itemBuilder: (context, index) {
          if (index < _items.length) return ContentCard(item: _items[index]);
          return Center(
            child: _loadingMore
                ? const CircularProgressIndicator()
                : OutlinedButton.icon(
                    onPressed: () => _load(),
                    icon: const Icon(Icons.expand_more),
                    label: const Text('Charger la suite'),
                  ),
          );
        },
      ),
    );
  }
}
