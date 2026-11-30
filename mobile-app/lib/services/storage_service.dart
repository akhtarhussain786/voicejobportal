import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/seeker_profile_model.dart';
import '../models/user_model.dart';

class StorageService {
  static const String _keyToken = 'auth_jwt_token';
  static const String _keyUser = 'auth_user_data';
  static const String _keyProfile = 'seeker_profile_data';
  static const String _keyLocale = 'app_locale';
  static const String _keyVoiceSpeed = 'voice_speech_rate';
  static const String _keyServerUrl = 'custom_server_url';
  static const String _keyRole = 'auth_role';

  static SharedPreferences? _prefs;

  static Future<void> init() async {
    _prefs ??= await SharedPreferences.getInstance();
  }

  // Token Management
  static Future<void> saveToken(String token) async {
    await init();
    await _prefs!.setString(_keyToken, token);
  }

  static String? getToken() {
    return _prefs?.getString(_keyToken);
  }

  static bool hasToken() {
    final t = getToken();
    return t != null && t.isNotEmpty;
  }

  static Future<void> clearToken() async {
    await init();
    await _prefs!.remove(_keyToken);
    await _prefs!.remove(_keyUser);
    await _prefs!.remove(_keyProfile);
    await _prefs!.remove(_keyRole);
  }

  // Role Management ('seeker' | 'recruiter')
  static Future<void> saveRole(String role) async {
    await init();
    await _prefs!.setString(_keyRole, role);
  }

  static String getRole() {
    return _prefs?.getString(_keyRole) ?? 'seeker';
  }

  // User & Profile
  static Future<void> saveUser(UserModel user) async {
    await init();
    await _prefs!.setString(_keyUser, jsonEncode(user.toJson()));
  }

  static UserModel? getUser() {
    final data = _prefs?.getString(_keyUser);
    if (data == null) return null;
    try {
      return UserModel.fromJson(jsonDecode(data));
    } catch (_) {
      return null;
    }
  }

  static Future<void> saveProfile(SeekerProfileModel profile) async {
    await init();
    await _prefs!.setString(_keyProfile, jsonEncode(profile.toJson()));
  }

  static SeekerProfileModel? getProfile() {
    final data = _prefs?.getString(_keyProfile);
    if (data == null) return null;
    try {
      return SeekerProfileModel.fromJson(jsonDecode(data));
    } catch (_) {
      return null;
    }
  }

  // Locale (Hindi default: 'hi', or 'en')
  static Future<void> saveLocale(String locale) async {
    await init();
    await _prefs!.setString(_keyLocale, locale);
  }

  static String getLocale() {
    return _prefs?.getString(_keyLocale) ?? 'hi';
  }

  // Voice Rate (Default: 0.55 for brisk, clear Hindi articulation)
  static Future<void> saveVoiceSpeed(double rate) async {
    await init();
    await _prefs!.setDouble(_keyVoiceSpeed, rate);
  }

  static double getVoiceSpeed() {
    return _prefs?.getDouble(_keyVoiceSpeed) ?? 0.55;
  }

  // Server URL Management
  static Future<void> saveServerUrl(String url) async {
    await init();
    await _prefs!.setString(_keyServerUrl, url);
  }

  static String? getServerUrl() {
    return _prefs?.getString(_keyServerUrl);
  }
}
