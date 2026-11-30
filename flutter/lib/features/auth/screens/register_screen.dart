import 'package:material_ui/material_ui.dart';

import 'auth_screen.dart';

class RegisterScreen extends StatelessWidget {
  const RegisterScreen({super.key});
  @override
  Widget build(BuildContext context) =>
      const AuthScreen(mode: AuthMode.register);
}
