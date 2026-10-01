import '../models/user.dart';
import 'api_client.dart';

class AuthService {
  static Future<AppUser> login(String email, String password) async {
    final response = await ApiClient.dio.post('/auth/login', data: {
      'email': email,
      'password': password,
      'device_name': 'mobile',
    });
    final data = response.data['data'];
    await ApiClient.saveToken(data['token']);
    return AppUser.fromJson(data['user']);
  }

  static Future<AppUser> register(
      String name, String email, String password, String passwordConfirmation) async {
    final response = await ApiClient.dio.post('/auth/register', data: {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': 'mobile',
    });
    final data = response.data['data'];
    await ApiClient.saveToken(data['token']);
    return AppUser.fromJson(data['user']);
  }

  static Future<void> logout() async {
    try {
      await ApiClient.dio.post('/auth/logout');
    } catch (_) {
      // Token mungkin sudah tidak valid; tetap lanjut bersihkan sesi
    } finally {
      await ApiClient.clearToken();
    }
  }

  static Future<AppUser?> getCurrentUser() async {
    final token = await ApiClient.getToken();
    if (token == null) return null;
    try {
      final response = await ApiClient.dio.get('/auth/me');
      return AppUser.fromJson(response.data['data']);
    } catch (_) {
      await ApiClient.clearToken();
      return null;
    }
  }
}