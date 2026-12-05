import 'package:flutter_test/flutter_test.dart';
import 'package:arsipku_mobile/models/document.dart';

void main() {
  group('AppDocument.fromJson', () {
    test('memetakan seluruh bidang dari balasan API', () {
      final doc = AppDocument.fromJson({
        'id': 7,
        'title': 'SIM C',
        'document_number': '3309-1234-5678',
        'expiry_date': '2027-03-15',
        'days_until_expiry': 100,
        'expiry_status': 'aman',
        'notes': 'Perpanjang di Satpas Boyolali',
        'status': 'aktif',
        'category': null,
        'files': null,
      });

      expect(doc.id, 7);
      expect(doc.title, 'SIM C');
      expect(doc.documentNumber, '3309-1234-5678');
      expect(doc.expiryDate, '2027-03-15');
      expect(doc.daysUntilExpiry, 100);
      expect(doc.expiryStatus, 'aman');
      expect(doc.notes, 'Perpanjang di Satpas Boyolali');
      expect(doc.status, 'aktif');
      expect(doc.category, isNull);
      expect(doc.files, isNull);
    });

    test('menerima dokumen tanpa bidang opsional', () {
      final doc = AppDocument.fromJson({
        'id': 1,
        'title': 'Kartu Keluarga',
        'expiry_status': 'tanpa_masa_berlaku',
        'status': 'aktif',
      });

      expect(doc.documentNumber, isNull);
      expect(doc.expiryDate, isNull);
      expect(doc.daysUntilExpiry, isNull);
      expect(doc.notes, isNull);
      expect(doc.category, isNull);
      expect(doc.files, isNull);
    });

    test('mengubah daftar berkas kosong menjadi list kosong, bukan null', () {
      final doc = AppDocument.fromJson({
        'id': 2,
        'title': 'STNK',
        'expiry_status': 'aman',
        'status': 'aktif',
        'files': [],
      });

      expect(doc.files, isNotNull);
      expect(doc.files, isEmpty);
    });
  });
}