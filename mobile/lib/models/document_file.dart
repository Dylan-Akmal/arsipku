class AppDocumentFile {
  final int id;
  final String originalName;
  final String mimeType;
  final int sizeBytes;

  AppDocumentFile({
    required this.id,
    required this.originalName,
    required this.mimeType,
    required this.sizeBytes,
  });

  factory AppDocumentFile.fromJson(Map<String, dynamic> json) {
    return AppDocumentFile(
      id: json['id'],
      originalName: json['original_name'],
      mimeType: json['mime_type'],
      sizeBytes: json['size_bytes'],
    );
  }
}