import 'package:flutter/material.dart';
import '../models/category.dart';
import '../models/document.dart';
import '../services/document_service.dart';

class DocumentFormScreen extends StatefulWidget {
  final List<DocCategory> categories;
  final AppDocument? document;

  const DocumentFormScreen({super.key, required this.categories, this.document});

  @override
  State<DocumentFormScreen> createState() => _DocumentFormScreenState();
}

class _DocumentFormScreenState extends State<DocumentFormScreen> {
  int? _categoryId;
  final _titleController = TextEditingController();
  final _numberController = TextEditingController();
  final _notesController = TextEditingController();
  DateTime? _expiryDate;
  bool _isSaving = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    final doc = widget.document;
    if (doc != null) {
      _categoryId = doc.category?.id;
      _titleController.text = doc.title;
      _numberController.text = doc.documentNumber ?? '';
      _notesController.text = doc.notes ?? '';
      if (doc.expiryDate != null) {
        _expiryDate = DateTime.tryParse(doc.expiryDate!);
      }
    }
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _expiryDate ?? DateTime.now(),
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
    );
    if (picked != null) setState(() => _expiryDate = picked);
  }

  String _formatDate(DateTime date) {
    return '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
  }

  Future<void> _handleSave() async {
    if (_categoryId == null || _titleController.text.trim().isEmpty) {
      setState(() => _errorMessage = 'Kategori dan judul wajib diisi.');
      return;
    }

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    final payload = {
      'category_id': _categoryId,
      'title': _titleController.text.trim(),
      if (_numberController.text.trim().isNotEmpty) 'document_number': _numberController.text.trim(),
      if (_expiryDate != null) 'expiry_date': _formatDate(_expiryDate!),
      if (_notesController.text.trim().isNotEmpty) 'notes': _notesController.text.trim(),
    };

    try {
      if (widget.document != null) {
        await DocumentService.updateDocument(widget.document!.id, payload);
      } else {
        await DocumentService.createDocument(payload);
      }
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } catch (e) {
      setState(() => _errorMessage = 'Gagal menyimpan dokumen.');
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isEditing = widget.document != null;

    return Scaffold(
      appBar: AppBar(title: Text(isEditing ? 'Ubah Dokumen' : 'Tambah Dokumen')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DropdownButtonFormField<int>(
              initialValue: _categoryId,
              decoration: const InputDecoration(labelText: 'Kategori', border: OutlineInputBorder()),
              items: widget.categories
                  .map((c) => DropdownMenuItem(value: c.id, child: Text(c.name)))
                  .toList(),
              onChanged: (value) => setState(() => _categoryId = value),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _titleController,
              decoration: const InputDecoration(labelText: 'Judul Dokumen', border: OutlineInputBorder()),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _numberController,
              decoration:
                  const InputDecoration(labelText: 'Nomor Dokumen (opsional)', border: OutlineInputBorder()),
            ),
            const SizedBox(height: 16),
            InkWell(
              onTap: _pickDate,
              child: InputDecorator(
                decoration:
                    const InputDecoration(labelText: 'Tanggal Berlaku (opsional)', border: OutlineInputBorder()),
                child: Text(_expiryDate != null ? _formatDate(_expiryDate!) : 'Pilih tanggal'),
              ),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _notesController,
              maxLines: 2,
              decoration: const InputDecoration(labelText: 'Catatan (opsional)', border: OutlineInputBorder()),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 12),
              Text(_errorMessage!, style: const TextStyle(color: Colors.red)),
            ],
            const SizedBox(height: 24),
            ElevatedButton(
              onPressed: _isSaving ? null : _handleSave,
              style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 14)),
              child: Text(_isSaving ? 'Menyimpan...' : 'Simpan'),
            ),
          ],
        ),
      ),
    );
  }
}