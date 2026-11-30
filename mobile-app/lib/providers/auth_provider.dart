import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import '../models/seeker_profile_model.dart';
import '../models/user_model.dart';
import '../services/api_service.dart';
import '../services/storage_service.dart';

enum AuthStatus { unauthenticated, authenticating, authenticated, error }

class AuthProvider extends ChangeNotifier {
  final ApiService _apiService = ApiService();

  AuthStatus _status = AuthStatus.unauthenticated;
  String? _errorMessage;
  UserModel? _currentUser;
  SeekerProfileModel? _currentProfile;
  String? _pendingMobile;

  // Role the user is signing in as ('seeker' | 'recruiter').
  String _selectedRole = 'seeker';

  AuthStatus get status => _status;
  String? get errorMessage => _errorMessage;
  UserModel? get currentUser => _currentUser;
  SeekerProfileModel? get currentProfile => _currentProfile;
  String? get pendingMobile => _pendingMobile;
  bool get isAuthenticated => _status == AuthStatus.authenticated;

  String get selectedRole => _selectedRole;
  set selectedRole(String role) {
    _selectedRole = role;
    notifyListeners();
  }

  // Effective role: the signed-in user's role once authenticated, else the
  // role chosen on the login screen.
  String get role => _currentUser?.role ?? _selectedRole;
  bool get isRecruiter => role == 'recruiter';

  AuthProvider() {
    _checkInitialAuth();
  }

  Future<void> _checkInitialAuth() async {
    if (StorageService.hasToken()) {
      _status = AuthStatus.authenticated;
      _currentUser = StorageService.getUser();
      _currentProfile = StorageService.getProfile();
      _selectedRole = StorageService.getRole();
      notifyListeners();

      // Refresh fresh seeker profile from API in background (seekers only)
      if (!isRecruiter) {
        try {
          final profile = await _apiService.getProfile();
          if (profile != null) {
            _currentProfile = profile;
            await StorageService.saveProfile(profile);
            notifyListeners();
          }
        } catch (_) {}
      }
    } else {
      _status = AuthStatus.unauthenticated;
      notifyListeners();
    }
  }

  // 1. Send OTP to mobile
  Future<bool> sendOtp(String mobile) async {
    _status = AuthStatus.authenticating;
    _errorMessage = null;
    _pendingMobile = mobile;
    notifyListeners();

    try {
      final res = await _apiService.sendOtp(mobile, role: _selectedRole);
      if (res['status'] == 'success') {
        _status = AuthStatus.unauthenticated;
        notifyListeners();
        return true;
      } else {
        _errorMessage = res['message'] ?? 'ओटीपी भेजने में समस्या हुई।';
        _status = AuthStatus.error;
        notifyListeners();
        return false;
      }
    } catch (e) {
      if (e is DioException && e.response?.data is Map) {
        final data = e.response!.data as Map;
        _errorMessage = data['message']?.toString() ?? 'सर्वर एरर (${e.response?.statusCode})';
      } else {
        _errorMessage = 'सर्वर से संपर्क नहीं हो पाया। कृपया इंटरनेट चेक करें।';
      }
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  // 2. Verify OTP and authenticate
  Future<bool> verifyOtp(String otp) async {
    if (_pendingMobile == null) return false;

    _status = AuthStatus.authenticating;
    _errorMessage = null;
    notifyListeners();

    try {
      final res =
          await _apiService.verifyOtp(_pendingMobile!, otp, role: _selectedRole);
      if (res['status'] == 'success' && res['data'] != null) {
        final token = res['data']['token'];
        final userJson = res['data']['user'];

        await StorageService.saveToken(token);
        if (userJson != null) {
          _currentUser = UserModel.fromJson(userJson);
          await StorageService.saveUser(_currentUser!);
          _selectedRole = _currentUser!.role;
        }
        await StorageService.saveRole(_selectedRole);

        // Seekers get their profile pre-fetched for onboarding routing.
        // Recruiters load their profile/dashboard inside the recruiter area.
        if (!isRecruiter) {
          _currentProfile = await _apiService.getProfile();
          if (_currentProfile != null) {
            await StorageService.saveProfile(_currentProfile!);
          }
        }

        _status = AuthStatus.authenticated;
        notifyListeners();
        return true;
      } else {
        _errorMessage = res['message'] ?? 'गलत ओटीपी कोड।';
        _status = AuthStatus.error;
        notifyListeners();
        return false;
      }
    } catch (e) {
      if (e is DioException && e.response?.data is Map) {
        final data = e.response!.data as Map;
        _errorMessage = data['message']?.toString() ?? 'ओटीपी सत्यापन विफल हुआ।';
      } else {
        _errorMessage = 'ओटीपी सत्यापन विफल हुआ। कृपया पुनः प्रयास करें।';
      }
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  // 3. Update Profile Data
  Future<bool> updateProfile(Map<String, dynamic> data) async {
    try {
      final updated = await _apiService.updateProfile(data);
      if (updated != null) {
        _currentProfile = updated;
        await StorageService.saveProfile(updated);
        notifyListeners();
        return true;
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  // 4. Logout
  Future<void> logout() async {
    await StorageService.clearToken();
    _currentUser = null;
    _currentProfile = null;
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }
}
