import 'package:material_ui/material_ui.dart';

import 'auth_screen.dart';

class LoginScreen extends StatelessWidget {
  const LoginScreen({super.key});
  @override
  Widget build(BuildContext context) => const AuthScreen(mode: AuthMode.login);
}
