import 'dart:typed_data';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:open_file/open_file.dart';
import 'package:path_provider/path_provider.dart';
import '../models/document.dart';
import '../models/document_file.dart';
import '../services/document_service.dart';
import '../widgets/expiry_badge.dart';

class DocumentDetailScreen extends StatefulWidget {
  final int documentId;

  const DocumentDetailScreen({super.key, required this.documentId});

  @override
  State<DocumentDetailScreen> createState() => _DocumentDetailScreenState();
}

class _DocumentDetailScreenState extends State<DocumentDetailScreen> {
  AppDocument? _document;
  bool _isLoading = true;
  bool _isUploading = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _loadDocument();
  }

  Future<void> _loadDocument() async {
    setState(() => _isLoading = true);
    final doc = await DocumentService.fetchDocument(widget.documentId);
    setState(() {
      _document = doc;
      _isLoading = false;
    });
  }

  Future<void> _showSourcePicker() async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (context) => SafeArea(
        child: Wrap(
          children: [
            ListTile(
              leading: const Icon(Icons.camera_alt),
              title: const Text('Ambil Foto'),
              onTap: () => Navigator.pop(context, ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Pilih dari Galeri'),
              onTap: () => Navigator.pop(context, ImageSource.gallery),
            ),
          ],
        ),
      ),
    );

    if (source == null) return;

    final picked = await ImagePicker().pickImage(source: source, imageQuality: 85);
    if (picked == null) return;

    await _uploadFile(picked.path);
  }

  Future<void> _uploadFile(String path) async {
    setState(() {
      _isUploading = true;
      _errorMessage = null;
    });
    try {
      await DocumentService.uploadDocumentFile(widget.documentId, path);
      await _loadDocument();
    } catch (e) {
      setState(() => _errorMessage = 'Gagal mengunggah berkas. Pastikan ukurannya di bawah 5 MB.');
    } finally {
      if (mounted) setState(() => _isUploading = false);
    }
  }

  Future<void> _openFile(AppDocumentFile file) async {
    final bytes = await DocumentService.downloadDocumentFile(widget.documentId, file.id);

    if (file.mimeType.startsWith('image/')) {
      if (!mounted) return;
      showDialog(
        context: context,
        builder: (context) => Dialog(
          child: InteractiveViewer(child: Image.memory(Uint8List.fromList(bytes))),
        ),
      );
    } else {
      final dir = await getTemporaryDirectory();
      final tempFile = File('${dir.path}/${file.originalName}');
      await tempFile.writeAsBytes(bytes);
      await OpenFile.open(tempFile.path);
    }
  }

  Future<void> _deleteFile(AppDocumentFile file) async {
    await DocumentService.deleteDocumentFile(widget.documentId, file.id);
    await _loadDocument();
  }

  String _formatSize(int bytes) {
    if (bytes < 1024) return '$bytes B';
    if (bytes < 1024 * 1024) return '${(bytes / 1024).toStringAsFixed(1)} KB';
    return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Detail Dokumen')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _document == null
              ? const Center(child: Text('Dokumen tidak ditemukan.'))
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(_document!.title,
                                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                                ),
                                ExpiryBadge(status: _document!.expiryStatus),
                              ],
                            ),
                            Text(_document!.category?.name ?? '-',
                                style: const TextStyle(color: Colors.grey)),
                            const SizedBox(height: 12),
                            Text('Nomor Dokumen: ${_document!.documentNumber ?? '-'}'),
                            Text('Tanggal Berlaku: ${_document!.expiryDate ?? '-'}'),
                            Text('Catatan: ${_document!.notes ?? '-'}'),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text('Berkas (${_document!.files?.length ?? 0}/10)',
                                    style: const TextStyle(fontWeight: FontWeight.bold)),
                                ElevatedButton.icon(
                                  onPressed: _isUploading ||
                                          (_document!.files?.length ?? 0) >= 10
                                      ? null
                                      : _showSourcePicker,
                                  icon: const Icon(Icons.upload_file, size: 18),
                                  label: Text(_isUploading ? 'Mengunggah...' : 'Unggah'),
                                ),
                              ],
                            ),
                            if (_errorMessage != null) ...[
                              const SizedBox(height: 8),
                              Text(_errorMessage!, style: const TextStyle(color: Colors.red)),
                            ],
                            const SizedBox(height: 8),
                            if (_document!.files == null || _document!.files!.isEmpty)
                              const Text('Belum ada berkas. Format: JPG, PNG, PDF, maks 5 MB.',
                                  style: TextStyle(color: Colors.grey))
                            else
                              ..._document!.files!.map((file) => ListTile(
                                    contentPadding: EdgeInsets.zero,
                                    title: Text(file.originalName, overflow: TextOverflow.ellipsis),
                                    subtitle: Text(_formatSize(file.sizeBytes)),
                                    onTap: () => _openFile(file),
                                    trailing: IconButton(
                                      icon: const Icon(Icons.delete, color: Colors.red),
                                      onPressed: () => _deleteFile(file),
                                    ),
                                  )),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
    );
  }
}