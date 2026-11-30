import 'package:material_ui/material_ui.dart';

import 'auth_screen.dart';

class ResetPasswordScreen extends StatelessWidget {
  final String? token;
  const ResetPasswordScreen({super.key, this.token});

  @override
  Widget build(BuildContext context) =>
      AuthScreen(mode: AuthMode.resetPassword, initialToken: token);
}
