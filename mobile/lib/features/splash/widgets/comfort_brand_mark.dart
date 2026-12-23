import 'package:flutter/material.dart';

class ComfortBrandMark extends StatelessWidget {
  const ComfortBrandMark({required this.size, super.key});

  final double size;

  @override
  Widget build(BuildContext context) {
    return SizedBox.square(
      dimension: size,
      child: Image.asset('assets/images/comfort.png', fit: BoxFit.contain),
    );
  }
}
