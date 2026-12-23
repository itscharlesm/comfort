import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../../theme/app_colors.dart';
import '../../authentication/pages/login_page.dart';
import '../../authentication/pages/sign_up_page.dart';
import '../widgets/comfort_brand_mark.dart';
import '../widgets/welcome_primary_button.dart';

class WelcomeScreen extends StatelessWidget {
  const WelcomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.ivory,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            final compact = constraints.maxHeight < 720;
            final horizontalPadding = constraints.maxWidth < 360 ? 24.0 : 32.0;
            final availableLogoWidth =
                constraints.maxWidth - (horizontalPadding * 2);
            final logoSize = math
                .min(
                  math.min(availableLogoWidth, constraints.maxHeight * 0.38),
                  320.0,
                )
                .clamp(160.0, 320.0);

            return SingleChildScrollView(
              child: ConstrainedBox(
                constraints: BoxConstraints(minHeight: constraints.maxHeight),
                child: Padding(
                  padding: EdgeInsets.fromLTRB(
                    horizontalPadding,
                    compact ? 12 : 20,
                    horizontalPadding,
                    16,
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(child: ComfortBrandMark(size: logoSize)),
                      SizedBox(height: compact ? 16 : 24),
                      _WelcomeCopy(
                        headlineSize: constraints.maxWidth < 360 ? 31 : 35,
                      ),
                      SizedBox(height: compact ? 16 : 24),
                      WelcomePrimaryButton(
                        onPressed: () {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const SignUpPage(),
                            ),
                          );
                        },
                      ),
                      const SizedBox(height: 8),
                      TextButton(
                        onPressed: () {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const LoginPage(),
                            ),
                          );
                        },
                        style: TextButton.styleFrom(
                          foregroundColor: AppColors.deepTeal,
                          minimumSize: const Size.fromHeight(44),
                        ),
                        child: const Text.rich(
                          TextSpan(
                            style: TextStyle(fontSize: 14),
                            children: [
                              TextSpan(
                                text: 'Already have an account? ',
                                style: TextStyle(color: AppColors.muted),
                              ),
                              TextSpan(
                                text: 'Log In',
                                style: TextStyle(
                                  color: AppColors.deepTeal,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      const _WelcomeFooter(),
                    ],
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _WelcomeCopy extends StatelessWidget {
  const _WelcomeCopy({required this.headlineSize});

  final double headlineSize;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          'On-Demand Massage\nat Home',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: AppColors.ink,
            fontFamily: 'serif',
            fontSize: headlineSize,
            height: 1.08,
            fontWeight: FontWeight.w500,
          ),
        ),
        const SizedBox(height: 12),
        ConstrainedBox(
          constraints: BoxConstraints(maxWidth: 330),
          child: Text(
            'Discover soothing massages and book a little time to feel good, right at home.',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: AppColors.muted,
              fontSize: 14,
              height: 1.55,
            ),
          ),
        ),
      ],
    );
  }
}

class _WelcomeFooter extends StatelessWidget {
  const _WelcomeFooter();

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        const Expanded(child: Divider(color: AppColors.fieldBorder, height: 1)),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Container(
            width: 5,
            height: 5,
            decoration: const BoxDecoration(
              color: AppColors.warmGold,
              shape: BoxShape.circle,
            ),
          ),
        ),
        const Expanded(child: Divider(color: AppColors.fieldBorder, height: 1)),
      ],
    );
  }
}
