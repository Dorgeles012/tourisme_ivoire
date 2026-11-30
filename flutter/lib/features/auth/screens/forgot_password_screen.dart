import 'package:material_ui/material_ui.dart';

import 'auth_screen.dart';

class ForgotPasswordScreen extends StatelessWidget {
  const ForgotPasswordScreen({super.key});
  @override
  Widget build(BuildContext context) =>
      const AuthScreen(mode: AuthMode.forgotPassword);
}
