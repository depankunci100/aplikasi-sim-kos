import 'package:flutter/material.dart';
import '../constants/app_colors.dart';

/// Vector icon mark for RuangKita (house outline + 4-pane window + wave + location pin).
class RuangKitaIcon extends StatelessWidget {
  final double size;
  final bool onDark;

  const RuangKitaIcon({
    super.key,
    this.size = 48,
    this.onDark = false,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(
        painter: _RuangKitaIconPainter(onDark: onDark),
      ),
    );
  }
}

/// Full RuangKita brand lockup (icon + "RuangKita" wordmark + optional tagline).
class RuangKitaLogo extends StatelessWidget {
  final double iconSize;
  final double fontSize;
  final bool showTagline;
  final bool onDark;
  final bool vertical;

  const RuangKitaLogo({
    super.key,
    this.iconSize = 56,
    this.fontSize = 28,
    this.showTagline = true,
    this.onDark = false,
    this.vertical = true,
  });

  @override
  Widget build(BuildContext context) {
    final wordmark = Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment:
          vertical ? CrossAxisAlignment.center : CrossAxisAlignment.start,
      children: [
        RichText(
          text: TextSpan(
            style: TextStyle(
              fontSize: fontSize,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.6,
              height: 1.1,
            ),
            children: [
              TextSpan(
                text: 'Sewa',
                style: TextStyle(
                  color: onDark ? Colors.white : AppColors.navy,
                ),
              ),
              const TextSpan(
                text: 'Hunian',
                style: TextStyle(
                  color: AppColors.accent,
                ),
              ),
            ],
          ),
        ),
        if (showTagline) ...[
          const SizedBox(height: 4),
          Text(
            'Temukan Hunian Terbaik untukmu',
            textAlign: vertical ? TextAlign.center : TextAlign.start,
            style: TextStyle(
              fontSize: fontSize * 0.46,
              fontWeight: FontWeight.w500,
              color: onDark
                  ? Colors.white.withAlpha(210)
                  : AppColors.navy.withAlpha(195),
            ),
          ),
        ],
      ],
    );

    if (vertical) {
      return Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          RuangKitaIcon(size: iconSize, onDark: onDark),
          const SizedBox(height: 12),
          wordmark,
        ],
      );
    }

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        RuangKitaIcon(size: iconSize, onDark: onDark),
        const SizedBox(width: 10),
        wordmark,
      ],
    );
  }
}

class _RuangKitaIconPainter extends CustomPainter {
  final bool onDark;

  _RuangKitaIconPainter({required this.onDark});

  @override
  void paint(Canvas canvas, Size size) {
    final sx = size.width / 120.0;
    final sy = size.height / 120.0;
    canvas.save();
    canvas.scale(sx, sy);

    // 1. Stylized House Frame
    final housePaint = Paint()..style = PaintingStyle.fill;
    if (onDark) {
      housePaint.color = Colors.white;
    } else {
      housePaint.shader = const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [AppColors.primary, AppColors.navy],
      ).createShader(const Rect.fromLTWH(10, 13, 92, 85));
    }

    final housePath = Path()
      ..moveTo(56, 14)
      ..lineTo(14, 43.5)
      ..cubicTo(11.8, 45, 10.5, 47.6, 10.5, 50.3)
      ..lineTo(10.5, 94.5)
      ..cubicTo(10.5, 96.4, 12.8, 97.4, 14.2, 96.1)
      ..cubicTo(18.5, 92.2, 21.8, 89.2, 24.5, 87.3)
      ..lineTo(24.5, 51.8)
      ..lineTo(56, 29.8)
      ..lineTo(87.5, 51.8)
      ..lineTo(87.5, 56.5)
      ..cubicTo(90.6, 55.9, 93.9, 56.1, 97, 57.1)
      ..cubicTo(99, 57.7, 101.5, 56.2, 101.5, 54)
      ..lineTo(101.5, 50.3)
      ..cubicTo(101.5, 47.6, 100.2, 45, 98, 43.5)
      ..lineTo(60.2, 14)
      ..cubicTo(58.9, 13, 57.1, 13, 56, 14)
      ..close();
    canvas.drawPath(housePath, housePaint);

    // 2. 4-Pane Window
    final windowPaint = Paint()
      ..style = PaintingStyle.fill
      ..color = onDark ? Colors.white : AppColors.navy;
    const panes = [
      Rect.fromLTWH(44, 47, 10, 10),
      Rect.fromLTWH(57, 47, 10, 10),
      Rect.fromLTWH(44, 60, 10, 10),
      Rect.fromLTWH(57, 60, 10, 10),
    ];
    for (final rect in panes) {
      canvas.drawRRect(
        RRect.fromRectAndRadius(rect, const Radius.circular(1.8)),
        windowPaint,
      );
    }

    // 3. Bottom Curved Swoosh
    final swooshPaint = Paint()
      ..style = PaintingStyle.fill
      ..color = onDark ? Colors.white.withAlpha(235) : AppColors.accent;
    final swooshPath = Path()
      ..moveTo(16, 101.5)
      ..cubicTo(32.5, 85.5, 55.5, 82.5, 76.5, 103.5)
      ..cubicTo(77.7, 104.7, 76.4, 106.7, 74.8, 105.9)
      ..cubicTo(56.2, 96.3, 36.2, 95.8, 17.8, 103.8)
      ..cubicTo(16.1, 104.5, 14.7, 102.7, 16, 101.5)
      ..close();
    canvas.drawPath(swooshPath, swooshPaint);

    // 4. Orange Location Pin (with cutout circle via evenOdd)
    final pinPaint = Paint()
      ..style = PaintingStyle.fill
      ..color = AppColors.accent;
    final pinPath = Path()
      ..fillType = PathFillType.evenOdd
      ..moveTo(90.5, 60)
      ..cubicTo(79.7, 60, 71, 68.7, 71, 79.4)
      ..cubicTo(71, 91.5, 85.2, 106.4, 89.1, 110.2)
      ..cubicTo(89.9, 111, 91.1, 111, 91.9, 110.2)
      ..cubicTo(95.8, 106.4, 110, 91.5, 110, 79.4)
      ..cubicTo(110, 68.7, 101.3, 60, 90.5, 60)
      ..close()
      ..addOval(Rect.fromCircle(center: const Offset(90.5, 79.2), radius: 7.0));
    canvas.drawPath(pinPath, pinPaint);

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _RuangKitaIconPainter oldDelegate) =>
      oldDelegate.onDark != onDark;
}
