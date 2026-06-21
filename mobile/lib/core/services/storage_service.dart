import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class StorageService {
  static final StorageService _instance = StorageService._internal();
  factory StorageService() => _instance;
  static StorageService get instance => _instance;
  StorageService._internal();

  final FlutterSecureStorage _secureStorage = const FlutterSecureStorage(
    aOptions: AndroidOptions(
      encryptedSharedPreferences: true,
    ),
  );
  SharedPreferences? _prefs;

  Future<void> initialize() async {
    _prefs = await SharedPreferences.getInstance();
  }

  // Secure Storage Methods
  Future<void> setString(String key, String value) async {
    await _secureStorage.write(key: key, value: value);
  }

  Future<String?> getString(String key) async {
    return await _secureStorage.read(key: key);
  }

  Future<void> setInt(String key, int value) async {
    await _secureStorage.write(key: key, value: value.toString());
  }

  Future<int?> getInt(String key) async {
    final value = await _secureStorage.read(key: key);
    return value != null ? int.tryParse(value) : null;
  }

  Future<void> setBool(String key, bool value) async {
    await _secureStorage.write(key: key, value: value.toString());
  }

  Future<bool?> getBool(String key) async {
    final value = await _secureStorage.read(key: key);
    return value != null ? bool.tryParse(value) : null;
  }

  Future<void> remove(String key) async {
    await _secureStorage.delete(key: key);
  }

  Future<void> clear() async {
    await _secureStorage.deleteAll();
    await _prefs?.clear();
  }

  // Shared Preferences Methods (for non-sensitive data)
  Future<void> setStringPref(String key, String value) async {
    await _prefs?.setString(key, value);
  }

  Future<String?> getStringPref(String key) async {
    return _prefs?.getString(key);
  }

  Future<void> setIntPref(String key, int value) async {
    await _prefs?.setInt(key, value);
  }

  Future<int?> getIntPref(String key) async {
    return _prefs?.getInt(key);
  }

  Future<void> setBoolPref(String key, bool value) async {
    await _prefs?.setBool(key, value);
  }

  Future<bool?> getBoolPref(String key) async {
    return _prefs?.getBool(key);
  }

  Future<void> removePref(String key) async {
    await _prefs?.remove(key);
  }
}
