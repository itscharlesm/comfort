import 'package:flutter/material.dart';

import 'features/splash/screens/welcome_page.dart';
import 'theme/app_colors.dart';

void main() {
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Get Comfort',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: AppColors.deepTeal,
          brightness: Brightness.light,
        ),
        scaffoldBackgroundColor: AppColors.ivory,
        useMaterial3: true,
      ),
      home: const WelcomeScreen(),
    );
  }
}
