import 'package:flutter/material.dart';

import '../../../theme/app_colors.dart';

class ComfortIllustration extends StatelessWidget {
  const ComfortIllustration({required this.height, super.key});

  final double height;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: height,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(26),
        child: Stack(
          children: [
            const Positioned.fill(
              child: CustomPaint(painter: _ComfortArtworkPainter()),
            ),
          ],
        ),
      ),
    );
  }
}

class _ComfortArtworkPainter extends CustomPainter {
  const _ComfortArtworkPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final width = size.width;
    final height = size.height;
    canvas.drawRect(
      Offset.zero & size,
      Paint()
        ..shader = const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            AppColors.illustrationWarm,
            AppColors.illustrationBlush,
            AppColors.illustrationTeal,
          ],
        ).createShader(Offset.zero & size),
    );

    canvas.drawCircle(
      Offset(width * 0.52, height * 0.43),
      height * 0.36,
      Paint()..color = AppColors.paper.withValues(alpha: 0.42),
    );
    _drawRibbons(canvas, size);
    _drawMassageScene(canvas, size);
  }

  void _drawRibbons(Canvas canvas, Size size) {
    final width = size.width;
    final height = size.height;
    final ribbon = Paint()
      ..color = AppColors.deepTeal.withValues(alpha: 0.34)
      ..style = PaintingStyle.stroke
      ..strokeWidth = height * 0.018
      ..strokeCap = StrokeCap.round;

    for (var index = 0; index < 2; index++) {
      final path = Path()
        ..moveTo(-width * 0.04, height * (0.78 + index * 0.08))
        ..cubicTo(
          width * 0.24,
          height * (0.67 + index * 0.08),
          width * 0.37,
          height * (0.88 + index * 0.06),
          width * 0.62,
          height * (0.76 + index * 0.08),
        )
        ..cubicTo(
          width * 0.82,
          height * (0.68 + index * 0.08),
          width * 0.91,
          height * (0.79 + index * 0.08),
          width * 1.04,
          height * (0.72 + index * 0.08),
        );
      canvas.drawPath(path, ribbon);
    }
  }

  void _drawMassageScene(Canvas canvas, Size size) {
    final width = size.width;
    final height = size.height;
    final line = Paint()
      ..color = AppColors.deepTeal
      ..style = PaintingStyle.stroke
      ..strokeWidth = height * 0.012
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final table = RRect.fromRectAndRadius(
      Rect.fromLTWH(width * 0.12, height * 0.67, width * 0.78, height * 0.14),
      Radius.circular(height * 0.07),
    );
    canvas.drawRRect(
      table,
      Paint()..color = AppColors.paper.withValues(alpha: 0.78),
    );
    canvas.drawRRect(
      table,
      line..color = AppColors.deepTeal.withValues(alpha: 0.24),
    );

    final body = Path()
      ..moveTo(width * 0.34, height * 0.62)
      ..cubicTo(
        width * 0.41,
        height * 0.52,
        width * 0.51,
        height * 0.50,
        width * 0.59,
        height * 0.57,
      )
      ..cubicTo(
        width * 0.68,
        height * 0.64,
        width * 0.78,
        height * 0.53,
        width * 0.88,
        height * 0.59,
      )
      ..lineTo(width * 0.87, height * 0.69)
      ..lineTo(width * 0.33, height * 0.69)
      ..close();
    canvas.drawPath(body, Paint()..color = AppColors.illustrationSkinShade);
    canvas.drawPath(body, line);

    final headCenter = Offset(width * 0.28, height * 0.59);
    canvas.drawOval(
      Rect.fromCenter(
        center: headCenter,
        width: width * 0.20,
        height: height * 0.20,
      ),
      Paint()..color = AppColors.illustrationSkinShade,
    );
    final hair = Path()
      ..moveTo(width * 0.19, height * 0.59)
      ..cubicTo(
        width * 0.17,
        height * 0.47,
        width * 0.33,
        height * 0.43,
        width * 0.39,
        height * 0.55,
      )
      ..quadraticBezierTo(
        width * 0.32,
        height * 0.51,
        width * 0.25,
        height * 0.57,
      )
      ..lineTo(width * 0.19, height * 0.59)
      ..close();
    canvas.drawPath(hair, Paint()..color = AppColors.brandPink);

    final face = Path()
      ..moveTo(width * 0.20, height * 0.58)
      ..quadraticBezierTo(
        width * 0.24,
        height * 0.55,
        width * 0.28,
        height * 0.58,
      )
      ..lineTo(width * 0.31, height * 0.59)
      ..quadraticBezierTo(
        width * 0.32,
        height * 0.60,
        width * 0.30,
        height * 0.61,
      )
      ..quadraticBezierTo(
        width * 0.28,
        height * 0.64,
        width * 0.24,
        height * 0.62,
      );
    canvas.drawPath(face, line..strokeWidth = height * 0.008);

    final closedEye = Path()
      ..moveTo(width * 0.22, height * 0.60)
      ..quadraticBezierTo(
        width * 0.24,
        height * 0.615,
        width * 0.26,
        height * 0.60,
      );
    canvas.drawPath(
      closedEye,
      Paint()
        ..color = AppColors.brandPink
        ..style = PaintingStyle.stroke
        ..strokeWidth = height * 0.009
        ..strokeCap = StrokeCap.round,
    );

    _drawMassageHands(canvas, size, line);
  }

  void _drawMassageHands(Canvas canvas, Size size, Paint outline) {
    final width = size.width;
    final height = size.height;
    final skin = Paint()..color = AppColors.illustrationSkin;
    final handOne = Path()
      ..moveTo(width * 0.48, height * 0.34)
      ..cubicTo(
        width * 0.47,
        height * 0.40,
        width * 0.48,
        height * 0.47,
        width * 0.51,
        height * 0.53,
      )
      ..quadraticBezierTo(
        width * 0.53,
        height * 0.57,
        width * 0.56,
        height * 0.54,
      )
      ..lineTo(width * 0.58, height * 0.50)
      ..lineTo(width * 0.55, height * 0.40)
      ..close();
    final handTwo = Path()
      ..moveTo(width * 0.68, height * 0.32)
      ..cubicTo(
        width * 0.67,
        height * 0.39,
        width * 0.68,
        height * 0.46,
        width * 0.70,
        height * 0.52,
      )
      ..quadraticBezierTo(
        width * 0.72,
        height * 0.56,
        width * 0.75,
        height * 0.53,
      )
      ..lineTo(width * 0.76, height * 0.48)
      ..lineTo(width * 0.74, height * 0.39)
      ..close();
    canvas.drawPath(handOne, skin);
    canvas.drawPath(handTwo, skin);
    canvas.drawPath(handOne, outline);
    canvas.drawPath(handTwo, outline);

    final fingerPaint = Paint()
      ..color = AppColors.brandPink
      ..style = PaintingStyle.stroke
      ..strokeWidth = height * 0.009
      ..strokeCap = StrokeCap.round;
    for (final offset in [0.0, 0.025, 0.05]) {
      final finger = Path()
        ..moveTo(width * (0.50 + offset), height * 0.46)
        ..quadraticBezierTo(
          width * (0.51 + offset),
          height * 0.50,
          width * (0.53 + offset),
          height * 0.53,
        );
      canvas.drawPath(finger, fingerPaint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
