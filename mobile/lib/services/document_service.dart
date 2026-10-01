import '../models/category.dart';
import '../models/document.dart';
import 'api_client.dart';
import 'dart:io';
import 'package:dio/dio.dart';
import '../models/document_file.dart';

class DocumentService {
  static Future<List<DocCategory>> fetchCategories() async {
    final response = await ApiClient.dio.get('/categories');
    final List data = response.data['data'];
    return data.map((e) => DocCategory.fromJson(e)).toList();
  }

  static Future<List<AppDocument>> fetchDocuments({String? search, String? expiry}) async {
    final response = await ApiClient.dio.get('/documents', queryParameters: {
      if (search != null && search.isNotEmpty) 'search': search,
      if (expiry != null && expiry.isNotEmpty) 'expiry': expiry,
    });
    final List data = response.data['data'];
    return data.map((e) => AppDocument.fromJson(e)).toList();
  }

  static Future<Map<String, dynamic>> fetchSummary() async {
    final response = await ApiClient.dio.get('/documents/summary');
    return response.data['data'];
  }

  static Future<void> createDocument(Map<String, dynamic> payload) async {
    await ApiClient.dio.post('/documents', data: payload);
  }

  static Future<void> updateDocument(int id, Map<String, dynamic> payload) async {
    await ApiClient.dio.put('/documents/$id', data: payload);
  }

  static Future<void> deleteDocument(int id) async {
    await ApiClient.dio.delete('/documents/$id');
  }

  static Future<void> renewDocument(int id, String expiryDate) async {
    await ApiClient.dio.post('/documents/$id/renew', data: {'expiry_date': expiryDate});
  }

  static Future<AppDocument> fetchDocument(int id) async {
    final response = await ApiClient.dio.get('/documents/$id');
    return AppDocument.fromJson(response.data['data']);
  }

  static Future<AppDocumentFile> uploadDocumentFile(int documentId, String filePath) async {
    final formData = FormData.fromMap({
      'file': await MultipartFile.fromFile(filePath),
    });
    final response = await ApiClient.dio.post('/documents/$documentId/files', data: formData);
    return AppDocumentFile.fromJson(response.data['data']);
  }

  static Future<void> deleteDocumentFile(int documentId, int fileId) async {
    await ApiClient.dio.delete('/documents/$documentId/files/$fileId');
  }

  static Future<List<int>> downloadDocumentFile(int documentId, int fileId) async {
    final response = await ApiClient.dio.get(
      '/documents/$documentId/files/$fileId',
      options: Options(responseType: ResponseType.bytes),
    );
    return response.data as List<int>;
  }
}