import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:palabapay_mobile/core/services/api_service.dart';
import 'package:palabapay_mobile/core/services/database_service.dart';
import 'package:palabapay_mobile/core/services/storage_service.dart';
import 'package:palabapay_mobile/core/services/sync_service.dart';
import 'package:palabapay_mobile/core/providers/auth_provider.dart';
import 'package:palabapay_mobile/core/providers/connectivity_provider.dart';
import 'package:palabapay_mobile/features/auth/screens/login_screen.dart';
import 'package:palabapay_mobile/features/home/screens/home_screen.dart';
import 'package:palabapay_mobile/core/theme/app_theme.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Initialize services
  await StorageService.instance.initialize();
  await DatabaseService.instance.initialize();
  await ApiService.instance.initialize();
  
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    SystemChrome.setPreferredOrientations([
      DeviceOrientation.portraitUp,
      DeviceOrientation.portraitDown,
    ]);

    return MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AuthProvider()),
        ChangeNotifierProvider(create: (_) => ConnectivityProvider()),
        ChangeNotifierProvider(create: (_) => SyncService()),
      ],
      child: Consumer<AuthProvider>(
        builder: (context, authProvider, _) {
          return MaterialApp(
            title: 'Palabapay',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.lightTheme,
            darkTheme: AppTheme.darkTheme,
            themeMode: ThemeMode.system,
            home: authProvider.isAuthenticated ? const HomeScreen() : const LoginScreen(),
          );
        },
      ),
    );
  }
}
