import 'package:flutter/material.dart';

class ExpiryBadge extends StatelessWidget {
  final String status;

  const ExpiryBadge({super.key, required this.status});

  @override
  Widget build(BuildContext context) {
    final labels = {
      'expired': 'Sudah Habis',
      'expiring_soon': 'Segera Habis',
      'valid': 'Masih Berlaku',
      'no_expiry': 'Tanpa Batas',
    };

    final colors = {
      'expired': Colors.red,
      'expiring_soon': Colors.orange,
      'valid': Colors.green,
      'no_expiry': Colors.grey,
    };

    final color = colors[status] ?? Colors.grey;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        labels[status] ?? status,
        style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600),
      ),
    );
  }
}