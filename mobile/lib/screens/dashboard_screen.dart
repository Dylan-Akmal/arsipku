import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/category.dart';
import '../models/document.dart';
import '../providers/auth_provider.dart';
import '../services/document_service.dart';
import '../widgets/expiry_badge.dart';
import 'document_form_screen.dart';
import 'login_screen.dart';
import 'document_detail_screen.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  List<AppDocument> _documents = [];
  List<DocCategory> _categories = [];
  Map<String, dynamic>? _summary;
  bool _isLoading = true;
  String _searchQuery = '';
  String? _expiryFilter;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    final results = await Future.wait([
      DocumentService.fetchDocuments(search: _searchQuery, expiry: _expiryFilter),
      DocumentService.fetchCategories(),
      DocumentService.fetchSummary(),
    ]);
    setState(() {
      _documents = results[0] as List<AppDocument>;
      _categories = results[1] as List<DocCategory>;
      _summary = results[2] as Map<String, dynamic>;
      _isLoading = false;
    });
  }

  Future<void> _openForm({AppDocument? document}) async {
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => DocumentFormScreen(categories: _categories, document: document),
      ),
    );
    if (saved == true) _loadData();
  }

  Future<void> _handleDelete(AppDocument doc) async {
    final typedTitle = await showDialog<String>(
      context: context,
      builder: (context) {
        final controller = TextEditingController();
        return AlertDialog(
          title: const Text('Hapus Dokumen'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Ketik "${doc.title}" untuk mengonfirmasi.'),
              const SizedBox(height: 12),
              TextField(controller: controller, decoration: const InputDecoration(border: OutlineInputBorder())),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
            TextButton(
              onPressed: () => Navigator.pop(context, controller.text),
              child: const Text('Hapus', style: TextStyle(color: Colors.red)),
            ),
          ],
        );
      },
    );

    if (typedTitle == doc.title) {
      await DocumentService.deleteDocument(doc.id);
      _loadData();
    }
  }

  Future<void> _handleRenew(AppDocument doc) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime.now().add(const Duration(days: 30)),
      firstDate: DateTime.now(),
      lastDate: DateTime(2100),
    );
    if (picked == null) return;
    final formatted =
        '${picked.year.toString().padLeft(4, '0')}-${picked.month.toString().padLeft(2, '0')}-${picked.day.toString().padLeft(2, '0')}';
    await DocumentService.renewDocument(doc.id, formatted);
    _loadData();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Arsipku'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () async {
              await context.read<AuthProvider>().logout();
              if (!context.mounted) return;
              Navigator.of(context).pushReplacement(
                MaterialPageRoute(builder: (_) => const LoginScreen()),
              );
            },
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () => _openForm(),
        child: const Icon(Icons.add),
      ),
      body: RefreshIndicator(
        onRefresh: _loadData,
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Text('Halo, ${auth.user?.name ?? ''}', style: const TextStyle(fontSize: 16)),
                  const SizedBox(height: 16),
                  if (_summary != null) _buildSummaryCards(),
                  const SizedBox(height: 16),
                  _buildFilters(),
                  const SizedBox(height: 16),
                  if (_documents.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 32),
                      child: Center(child: Text('Belum ada dokumen.')),
                    )
                  else
                    ..._documents.map(_buildDocumentCard),
                ],
              ),
      ),
    );
  }

  Widget _buildSummaryCards() {
    final counts = _summary!['counts'];
    final items = [
      ('Total', counts['total'], Colors.black87),
      ('Habis', counts['expired'], Colors.red),
      ('Segera', counts['expiring_soon'], Colors.orange),
      ('Berlaku', counts['valid'], Colors.green),
    ];

    return Row(
      children: items
          .map((item) => Expanded(
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Column(
                      children: [
                        Text('${item.$2}',
                            style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: item.$3)),
                        Text(item.$1, style: const TextStyle(fontSize: 11, color: Colors.grey)),
                      ],
                    ),
                  ),
                ),
              ))
          .toList(),
    );
  }

  Widget _buildFilters() {
    return Column(
      children: [
        TextField(
          decoration: const InputDecoration(
            hintText: 'Cari dokumen...',
            prefixIcon: Icon(Icons.search),
            border: OutlineInputBorder(),
          ),
          onSubmitted: (value) {
            _searchQuery = value;
            _loadData();
          },
        ),
        const SizedBox(height: 8),
        SizedBox(
          width: double.infinity,
          child: DropdownButtonFormField<String?>(
            initialValue: _expiryFilter,
            decoration: const InputDecoration(labelText: 'Filter Status', border: OutlineInputBorder()),
            items: const [
              DropdownMenuItem(value: null, child: Text('Semua Status')),
              DropdownMenuItem(value: 'expired', child: Text('Sudah Habis')),
              DropdownMenuItem(value: 'expiring_soon', child: Text('Segera Habis')),
              DropdownMenuItem(value: 'valid', child: Text('Masih Berlaku')),
              DropdownMenuItem(value: 'no_expiry', child: Text('Tanpa Batas')),
            ],
            onChanged: (value) {
              setState(() => _expiryFilter = value);
              _loadData();
            },
          ),
        ),
      ],
    );
  }

  Widget _buildDocumentCard(AppDocument doc) {
    return InkWell(
      onTap: () async {
        await Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => DocumentDetailScreen(documentId: doc.id)),
        );
        _loadData();
      },
      child: Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(doc.title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                ),
                ExpiryBadge(status: doc.expiryStatus),
              ],
            ),
            const SizedBox(height: 4),
            Text('${doc.category?.name ?? '-'} • ${doc.expiryDate ?? 'Tanpa tanggal'}',
                style: const TextStyle(color: Colors.grey, fontSize: 13)),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              children: [
                TextButton(onPressed: () => _openForm(document: doc), child: const Text('Ubah')),
                if (doc.expiryStatus != 'no_expiry')
                  TextButton(onPressed: () => _handleRenew(doc), child: const Text('Perpanjang')),
                TextButton(
                  onPressed: () => _handleDelete(doc),
                  style: TextButton.styleFrom(foregroundColor: Colors.red),
                  child: const Text('Hapus'),
                ),
              ],
            ),
          ],
        ),
      ),
      ),
    );
  }
}