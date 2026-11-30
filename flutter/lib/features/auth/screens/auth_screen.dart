import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:tourisme_ivoire/core/api/api_client.dart';
import 'package:tourisme_ivoire/core/network/network_info.dart';
import 'package:tourisme_ivoire/core/storage/secure_storage.dart';
import 'package:tourisme_ivoire/data/repositories/auth_repository.dart';
import 'package:tourisme_ivoire/data/providers/engagement_providers.dart';
import 'package:tourisme_ivoire/features/auth/widgets/auth_form_field.dart';

enum AuthMode { login, register, forgotPassword, resetPassword }

class AuthScreen extends StatefulWidget {
  final AuthMode mode;
  final String? initialToken;
  const AuthScreen({super.key, required this.mode, this.initialToken});

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _form = GlobalKey<FormState>();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  final _token = TextEditingController();
  late final _storage = SecureStorage();
  late final _auth = AuthRepository(
    ApiClient(secureStorage: _storage, networkInfo: NetworkInfoImpl()),
    _storage,
  );
  bool _busy = false;
  String? _message;
  bool get _register => widget.mode == AuthMode.register;
  bool get _forgot => widget.mode == AuthMode.forgotPassword;
  bool get _reset => widget.mode == AuthMode.resetPassword;

  @override
  void initState() {
    super.initState();
    _token.text = widget.initialToken ?? '';
  }

  @override
  void dispose() {
    _first.dispose();
    _last.dispose();
    _email.dispose();
    _password.dispose();
    _confirm.dispose();
    _token.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    if ((_register || _reset) && _password.text != _confirm.text) {
      setState(() => _message = 'Les mots de passe ne correspondent pas.');
      return;
    }
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      if (_forgot) {
        await _auth.forgotPassword(_email.text);
        if (mounted) {
          setState(
            () => _message = 'Si cette adresse existe, un lien de réinitialisation a été envoyé.',
          );
        }
      } else if (_reset) {
        await _auth.resetPassword(_token.text, _password.text);
        if (mounted) Navigator.of(context).pop(true);
      } else if (_register) {
        await _auth.register({
          'first_name': _first.text.trim(),
          'last_name': _last.text.trim(),
          'email': _email.text.trim(),
          'password': _password.text,
          'password_confirmation': _confirm.text,
        });
        if (mounted) await context.read<AuthProvider>().restoreSession();
        if (mounted) Navigator.of(context).pop(true);
      } else {
        await _auth.login(_email.text, _password.text);
        if (mounted) await context.read<AuthProvider>().restoreSession();
        if (mounted) Navigator.of(context).pop(true);
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _message =
              'La demande a échoué. Vérifiez vos informations et réessayez.',
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String? _required(String? value) => value == null || value.trim().isEmpty
      ? 'Ce champ est obligatoire.'
      : null;

  @override
  Widget build(BuildContext context) {
    final title = _reset
        ? 'Nouveau mot de passe'
        : _forgot
        ? 'Mot de passe oublié'
        : _register
        ? 'Créer un compte'
        : 'Connexion';
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Form(
                key: _form,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Icon(
                      (_forgot || _reset)
                          ? Icons.lock_reset
                          : _register
                          ? Icons.person_add_alt_1
                          : Icons.explore,
                      size: 54,
                      color: Theme.of(context).colorScheme.primary,
                    ),
                    const SizedBox(height: 20),
                    Text(
                      title,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.headlineSmall,
                    ),
                    const SizedBox(height: 22),
                    if (_register) ...[
                      AuthFormField(
                        controller: _first,
                        label: 'Prénom',
                        validator: _required,
                      ),
                      AuthFormField(
                        controller: _last,
                        label: 'Nom',
                        validator: _required,
                      ),
                    ],
                    if (_reset)
                      AuthFormField(
                        controller: _token,
                        label: 'Jeton de réinitialisation',
                        validator: _required,
                      ),
                    if (!_reset)
                      AuthFormField(
                        controller: _email,
                        label: 'Adresse e-mail',
                        keyboardType: TextInputType.emailAddress,
                        validator: (value) =>
                            value != null &&
                                RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$')
                                    .hasMatch(value.trim())
                            ? null
                            : 'Adresse e-mail invalide.',
                      ),
                    if (!_forgot) ...[
                      AuthFormField(
                        controller: _password,
                        label: 'Mot de passe',
                        obscureText: true,
                        validator: (value) =>
                            value != null && value.length >= (_reset ? 12 : 8)
                            ? null
                            : _reset
                            ? '12 caractères minimum.'
                            : '8 caractères minimum.',
                      ),
                    ],
                    if (_register || _reset)
                      AuthFormField(
                        controller: _confirm,
                        label: 'Confirmer le mot de passe',
                        obscureText: true,
                        validator: _required,
                      ),
                    if (_message != null)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Text(
                          _message!,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            color: Theme.of(context).colorScheme.error,
                          ),
                        ),
                      ),
                    FilledButton(
                      onPressed: _busy ? null : _submit,
                      child: _busy
                          ? const SizedBox.square(
                              dimension: 20,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Text(title),
                    ),
                    if (!_forgot && !_reset)
                      TextButton(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                const AuthScreen(mode: AuthMode.forgotPassword),
                          ),
                        ),
                        child: const Text('Mot de passe oublié ?'),
                      ),
                    if (!_register && !_forgot && !_reset)
                      TextButton(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                const AuthScreen(mode: AuthMode.register),
                          ),
                        ),
                        child: const Text('Créer un compte'),
                      ),
                    if (_register || _forgot || _reset)
                      TextButton(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                const AuthScreen(mode: AuthMode.login),
                          ),
                        ),
                        child: const Text('Retour à la connexion'),
                      ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
