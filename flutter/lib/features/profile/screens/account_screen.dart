import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/core/widgets/loading_widget.dart';
import 'package:tourisme_ivoire/data/providers/engagement_providers.dart';
import 'package:tourisme_ivoire/data/models/content_item.dart';
import 'package:tourisme_ivoire/features/auth/screens/login_screen.dart';
import 'package:tourisme_ivoire/features/profile/screens/edit_profile_screen.dart';
import 'package:tourisme_ivoire/shared/widgets/content_card.dart';

class AccountScreen extends StatefulWidget {
  final String section;
  const AccountScreen({super.key, required this.section});
  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  late final ApiClient api = ApiClient(
    secureStorage: SecureStorage(),
    networkInfo: NetworkInfoImpl(),
  );
  late Future<dynamic> request;
  @override
  void initState() {
    super.initState();
    request = _load();
  }

  Future<dynamic> _load() => api
      .get<dynamic>(
        widget.section == 'Favoris'
            ? '/favorites'
            : widget.section == 'Notifications'
            ? '/notifications'
            : '/profile',
      )
      .then((r) => r.data);
  Future<void> _refresh() async => setState(() => request = _load());

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(widget.section),
      actions: [
        if (widget.section == 'Profil')
          IconButton(
            tooltip: 'Modifier le profil',
            onPressed: () async {
              final body = await request;
              final data = body is Map ? body['data'] : null;
              final user = data is Map && data['user'] is Map
                  ? data['user']
                  : data;
              if (user is Map && mounted) {
                final saved = await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => EditProfileScreen(
                      user: Map<String, dynamic>.from(user),
                    ),
                  ),
                );
                if (saved == true) _refresh();
              }
            },
            icon: const Icon(Icons.edit_outlined),
          ),
      ],
    ),
    body: FutureBuilder<dynamic>(
      future: request,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const LoadingWidget();
        }
        if (snapshot.hasError) {
          return Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Text('Connectez-vous pour consulter cette page.'),
                FilledButton(
                  onPressed: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                  ).then((_) => _refresh()),
                  child: const Text('Se connecter'),
                ),
                TextButton(onPressed: _refresh, child: const Text('Réessayer')),
              ],
            ),
          );
        }
        final body = snapshot.data;
        final data = body is Map ? body['data'] : null;
        if (widget.section == 'Profil') {
          final user = data is Map && data['user'] is Map ? data['user'] : data;
          if (user is! Map) {
            return const Center(child: Text('Profil indisponible.'));
          }
          return ListView(
            padding: const EdgeInsets.all(20),
            children: [
              CircleAvatar(
                radius: 42,
                child: Text(
                  '${user['first_name'] ?? ''}'.isNotEmpty
                      ? '${user['first_name']}'.substring(0, 1).toUpperCase()
                      : '?',
                ),
              ),
              const SizedBox(height: 18),
              Center(
                child: Text(
                  '${user['first_name'] ?? ''} ${user['last_name'] ?? ''}',
                  style: Theme.of(context).textTheme.titleLarge,
                ),
              ),
              ListTile(
                leading: const Icon(Icons.email_outlined),
                title: Text('${user['email'] ?? ''}'),
              ),
              ListTile(
                leading: const Icon(Icons.notifications_outlined),
                title: const Text('Mes notifications'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => Navigator.pushNamed(context, '/notifications'),
              ),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: () async {
                  await context.read<AuthProvider>().logout();
                  if (context.mounted) {
                    Navigator.of(context).popUntil((route) => route.isFirst);
                  }
                },
                icon: const Icon(Icons.logout),
                label: const Text('Se déconnecter'),
              ),
              ListTile(
                leading: const Icon(Icons.phone_outlined),
                title: Text('${user['phone'] ?? 'Téléphone non renseigné'}'),
              ),
            ],
          );
        }
        final rows = data is List
            ? data
            : data is Map
            ? (data['data'] ??
                  data['favorites'] ??
                  data['notifications'] ??
                  const [])
            : const [];
        if (rows is! List || rows.isEmpty) {
          return RefreshIndicator(
            onRefresh: _refresh,
            child: ListView(
              children: [
                SizedBox(
                  height: 300,
                  child: Center(
                    child: Text(
                      widget.section == 'Favoris'
                          ? 'Aucun favori enregistré.'
                          : 'Aucune notification.',
                    ),
                  ),
                ),
              ],
            ),
          );
        }
        if (widget.section == 'Notifications') {
          return RefreshIndicator(
            onRefresh: _refresh,
            child: ListView(
              children: [
                for (final row in rows.whereType<Map>())
                  ListTile(
                    leading: const Icon(Icons.notifications_outlined),
                    title: Text('${row['title'] ?? 'Notification'}'),
                    subtitle: Text('${row['message'] ?? ''}'),
                    trailing: (row['is_read'] == 1 || row['is_read'] == true)
                        ? null
                        : const Icon(Icons.fiber_manual_record, size: 10),
                    onTap: () async {
                      final id = int.tryParse('${row['id']}');
                      if (id != null) {
                        try {
                          await api.put<dynamic>('/notifications/$id/read');
                          await _refresh();
                        } catch (_) {}
                      }
                    },
                  ),
              ],
            ),
          );
        }
        final items = rows.whereType<Map>().map((row) {
          final nested = row['content'] is Map
              ? Map<String, dynamic>.from(row['content'])
              : Map<String, dynamic>.from(row);
          final type =
              (row['content_type'] ??
                      row['_type'] ??
                      nested['_type'] ??
                      'destination')
                  .toString();
          return ContentItem.fromJson(nested, type);
        }).toList();
        return RefreshIndicator(
          onRefresh: _refresh,
          child: GridView.builder(
            padding: const EdgeInsets.all(14),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: .72,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
            ),
            itemCount: items.length,
            itemBuilder: (_, i) => ContentCard(item: items[i]),
          ),
        );
      },
    ),
  );
}
