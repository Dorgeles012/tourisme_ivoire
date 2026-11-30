import 'package:material_ui/material_ui.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';

class EditProfileScreen extends StatefulWidget {
  final Map<String, dynamic> user;
  const EditProfileScreen({super.key, required this.user});
  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  late final _first = TextEditingController(
    text: '${widget.user['first_name'] ?? ''}',
  );
  late final _last = TextEditingController(
    text: '${widget.user['last_name'] ?? ''}',
  );
  late final _phone = TextEditingController(
    text: '${widget.user['phone'] ?? ''}',
  );
  late final _api = ApiClient(
    secureStorage: SecureStorage(),
    networkInfo: NetworkInfoImpl(),
  );
  bool _saving = false;
  @override
  void dispose() {
    _first.dispose();
    _last.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    try {
      await _api.put<dynamic>(
        '/profile',
        data: {
          'first_name': _first.text.trim(),
          'last_name': _last.text.trim(),
          'phone': _phone.text.trim(),
        },
      );
      if (mounted) Navigator.pop(context, true);
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Impossible d’enregistrer les modifications.'),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Modifier mon profil')),
    body: ListView(
      padding: const EdgeInsets.all(20),
      children: [
        TextField(
          controller: _first,
          textCapitalization: TextCapitalization.words,
          decoration: const InputDecoration(labelText: 'Prénom'),
        ),
        const SizedBox(height: 14),
        TextField(
          controller: _last,
          textCapitalization: TextCapitalization.words,
          decoration: const InputDecoration(labelText: 'Nom'),
        ),
        const SizedBox(height: 14),
        TextField(
          controller: _phone,
          keyboardType: TextInputType.phone,
          decoration: const InputDecoration(labelText: 'Téléphone'),
        ),
        const SizedBox(height: 24),
        FilledButton(
          onPressed: _saving ? null : _save,
          child: _saving
              ? const CircularProgressIndicator()
              : const Text('Enregistrer'),
        ),
      ],
    ),
  );
}
