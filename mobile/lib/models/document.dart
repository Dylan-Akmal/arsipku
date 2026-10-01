import 'category.dart';
import 'document_file.dart';

class AppDocument {
  final int id;
  final String title;
  final String? documentNumber;
  final String? expiryDate;
  final int? daysUntilExpiry;
  final String expiryStatus;
  final String? notes;
  final String status;
  final DocCategory? category;
  final List<AppDocumentFile>? files;

  AppDocument({
    required this.id,
    required this.title,
    this.documentNumber,
    this.expiryDate,
    this.daysUntilExpiry,
    required this.expiryStatus,
    this.notes,
    required this.status,
    this.category,
    this.files,
  });

  factory AppDocument.fromJson(Map<String, dynamic> json) {
    return AppDocument(
      id: json['id'],
      title: json['title'],
      documentNumber: json['document_number'],
      expiryDate: json['expiry_date'],
      daysUntilExpiry: json['days_until_expiry'],
      expiryStatus: json['expiry_status'],
      notes: json['notes'],
      status: json['status'],
      category: json['category'] != null ? DocCategory.fromJson(json['category']) : null,
      files: json['files'] != null
      ? (json['files'] as List).map((e) => AppDocumentFile.fromJson(e)).toList()
      : null,
    );
  }
}