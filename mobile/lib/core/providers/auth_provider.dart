import 'package:flutter/foundation.dart';
import 'package:palabapay_mobile/core/services/api_service.dart';
import 'package:palabapay_mobile/core/services/storage_service.dart';
import 'package:palabapay_mobile/core/config/app_config.dart';
import 'package:palabapay_mobile/core/models/user.dart';

class AuthProvider with ChangeNotifier {
  final ApiService _apiService = ApiService.instance;
  final StorageService _storage = StorageService.instance;

  User? _user;
  bool _isAuthenticated = false;
  bool _isLoading = false;
  String? _errorMessage;

  User? get user => _user;
  bool get isAuthenticated => _isAuthenticated;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  AuthProvider() {
    _checkAuthStatus();
  }

  Future<void> _checkAuthStatus() async {
    final token = await _storage.getString(AppConfig.keyAuthToken);
    if (token != null) {
      _isAuthenticated = true;
      // Optionally fetch user details
      await fetchUserDetails();
    }
    notifyListeners();
  }

  Future<bool> login(String email, String password, String deviceName) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await _apiService.post('/auth/login', data: {
        'email': email,
        'password': password,
        'device_name': deviceName,
      });

      if (response.isSuccess && response.data != null) {
        final data = response.data;
        
        // Store tokens
        await _storage.setString(AppConfig.keyAuthToken, data['token']);
        await _storage.setString(AppConfig.keyRefreshToken, data['token']);
        
        // Store user info
        if (data['user'] != null) {
          _user = User.fromJson(data['user']);
          await _storage.setInt(AppConfig.keyUserId, _user!.id);
        }

        _isAuthenticated = true;
        _errorMessage = null;
        notifyListeners();
        return true;
      } else {
        _errorMessage = response.message ?? 'Login failed';
        _isAuthenticated = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = 'An error occurred during login';
      _isAuthenticated = false;
      notifyListeners();
      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> fetchUserDetails() async {
    try {
      final response = await _apiService.get('/auth/me');
      if (response.isSuccess && response.data != null) {
        _user = User.fromJson(response.data['user']);
        notifyListeners();
      }
    } catch (e) {
      print('Error fetching user details: $e');
    }
  }

  Future<void> logout() async {
    try {
      await _apiService.post('/auth/logout');
    } catch (e) {
      print('Error during logout: $e');
    } finally {
      // Clear local storage regardless of API call success
      await _storage.clear();
      _user = null;
      _isAuthenticated = false;
      notifyListeners();
    }
  }

  Future<bool> refreshToken() async {
    try {
      final response = await _apiService.post('/auth/refresh', data: {
        'device_name': 'mobile_app',
      });

      if (response.isSuccess && response.data != null) {
        await _storage.setString(AppConfig.keyAuthToken, response.data['token']);
        return true;
      }
      return false;
    } catch (e) {
      return false;
    }
  }
}
