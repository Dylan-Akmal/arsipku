import '../models/category.dart';
import '../models/document.dart';
import 'api_client.dart';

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
}