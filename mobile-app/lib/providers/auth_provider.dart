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
  String? _errorCode;
  UserModel? _currentUser;
  SeekerProfileModel? _currentProfile;
  String? _pendingMobile;
  // Dev-mode OTP surfaced by the backend only when OTP_DEV_MODE is on
  // (forced off in production), so the UI shows it only when present.
  String? _devOtpHint;
  late final Future<void> _initFuture;

  // Role the user is signing in as ('seeker' | 'recruiter').
  String _selectedRole = 'seeker';

  AuthStatus get status => _status;
  String? get errorMessage => _errorMessage;
  String? get errorCode => _errorCode;
  UserModel? get currentUser => _currentUser;
  SeekerProfileModel? get currentProfile => _currentProfile;
  String? get pendingMobile => _pendingMobile;
  String? get devOtpHint => _devOtpHint;
  bool get isAuthenticated => _status == AuthStatus.authenticated;

  String get selectedRole => _selectedRole;
  set selectedRole(String role) {
    _selectedRole = role;
    notifyListeners();
  }

  // Effective role: the signed-in user's role once authenticated, else the
  // role chosen on the login/register screen.
  String get role => _currentUser?.role ?? _selectedRole;
  bool get isRecruiter => role == 'recruiter';

  AuthProvider() {
    _initFuture = _checkInitialAuth();
  }

  Future<void> ensureInitialized() => _initFuture;

  Future<void> _checkInitialAuth() async {
    await StorageService.init();
    if (StorageService.hasToken()) {
      _status = AuthStatus.authenticated;
      _currentUser = StorageService.getUser();
      _currentProfile = StorageService.getProfile();
      _selectedRole = _currentUser?.role ?? StorageService.getRole();
      notifyListeners();

      // Refresh fresh seeker profile from API and validate session token
      if (!isRecruiter) {
        try {
          final profile = await _apiService.getProfile();
          if (profile != null) {
            _currentProfile = profile;
            await StorageService.saveProfile(profile);
            notifyListeners();
          }
        } on DioException catch (e) {
          if (e.response?.statusCode == 401) {
            await logout();
          }
        } catch (_) {}
      }
    } else {
      _status = AuthStatus.unauthenticated;
      notifyListeners();
    }
  }

  Future<void> _persistAuthSuccess(Map<String, dynamic> data) async {
    final token = data['token'];
    final userJson = data['user'];
    final profileJson = data['profile'];

    await StorageService.saveToken(token);
    if (userJson != null) {
      _currentUser = UserModel.fromJson(Map<String, dynamic>.from(userJson));
      await StorageService.saveUser(_currentUser!);
      _selectedRole = _currentUser!.role;
    }
    await StorageService.saveRole(_selectedRole);

    if (!isRecruiter) {
      if (profileJson is Map) {
        _currentProfile =
            SeekerProfileModel.fromJson(Map<String, dynamic>.from(profileJson));
      } else {
        _currentProfile = await _apiService.getProfile();
      }
      if (_currentProfile != null) {
        await StorageService.saveProfile(_currentProfile!);
      }
    } else {
      _currentProfile = null;
    }

    _status = AuthStatus.authenticated;
    notifyListeners();
  }

  String _extractDioError(Object e, String fallback) {
    if (e is DioException && e.response?.data is Map) {
      final data = e.response!.data as Map;
      final innerData = data['data'];
      if (innerData is Map && innerData['code'] != null) {
        _errorCode = innerData['code'].toString();
      }
      return data['message']?.toString() ??
          'सर्वर एरर (${e.response?.statusCode})';
    }
    return fallback;
  }

  // 1a. Login with Mobile/Email + Password
  Future<bool> loginWithPassword(String identifier, String password) async {
    _status = AuthStatus.authenticating;
    _errorMessage = null;
    _errorCode = null;
    notifyListeners();

    try {
      final res = await _apiService.loginWithPassword(identifier, password);
      if (res['status'] == 'success' && res['data'] != null) {
        await _persistAuthSuccess(Map<String, dynamic>.from(res['data']));
        return true;
      } else {
        _errorMessage = res['message'] ?? 'लॉगिन विफल हुआ।';
        _status = AuthStatus.error;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = _extractDioError(
        e,
        'सर्वर से संपर्क नहीं हो पाया। कृपया इंटरनेट चेक करें।',
      );
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  // 1b. Register New User & Create Profile
  Future<bool> registerUser(Map<String, dynamic> payload) async {
    _status = AuthStatus.authenticating;
    _errorMessage = null;
    _errorCode = null;
    notifyListeners();

    try {
      final res = await _apiService.registerUser(payload);
      if (res['status'] == 'success' && res['data'] != null) {
        await _persistAuthSuccess(Map<String, dynamic>.from(res['data']));
        return true;
      } else {
        _errorMessage = res['message'] ?? 'पंजीकरण विफल हुआ।';
        _status = AuthStatus.error;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = _extractDioError(
        e,
        'सर्वर से संपर्क नहीं हो पाया। कृपया इंटरनेट चेक करें।',
      );
      if (e is DioException && e.response?.statusCode == 409) {
        _errorCode = 'DUPLICATE_ACCOUNT';
      }
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  // 1c. Forgot Password - Request OTP
  Future<Map<String, dynamic>?> forgotPassword(String identifier) async {
    _errorMessage = null;
    _errorCode = null;
    try {
      final res = await _apiService.forgotPassword(identifier);
      if (res['status'] == 'success') {
        return res['data'] is Map
            ? Map<String, dynamic>.from(res['data'])
            : <String, dynamic>{};
      }
      _errorMessage = res['message'] ?? 'ओटीपी भेजने में समस्या हुई।';
      return null;
    } catch (e) {
      _errorMessage = _extractDioError(
        e,
        'सर्वर से संपर्क नहीं हो पाया। कृपया इंटरनेट चेक करें।',
      );
      return null;
    }
  }

  // 1d. Reset Password
  Future<bool> resetPassword(
      String identifier, String otp, String newPassword) async {
    _errorMessage = null;
    _errorCode = null;
    try {
      final res = await _apiService.resetPassword(identifier, otp, newPassword);
      if (res['status'] == 'success') {
        return true;
      }
      _errorMessage = res['message'] ?? 'पासवर्ड रीसेट विफल हुआ।';
      return false;
    } catch (e) {
      _errorMessage = _extractDioError(
        e,
        'पासवर्ड रीसेट विफल हुआ। कृपया पुनः प्रयास करें।',
      );
      return false;
    }
  }

  // 1e. Send OTP to mobile
  Future<bool> sendOtp(String mobile) async {
    _status = AuthStatus.authenticating;
    _errorMessage = null;
    _errorCode = null;
    _pendingMobile = mobile;
    notifyListeners();

    try {
      final res = await _apiService.sendOtp(mobile, role: _selectedRole);
      if (res['status'] == 'success') {
        final data = res['data'];
        _devOtpHint =
            (data is Map && data['dev_otp'] != null) ? '${data['dev_otp']}' : null;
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
      _errorMessage = _extractDioError(
        e,
        'सर्वर से संपर्क नहीं हो पाया। कृपया इंटरनेट चेक करें।',
      );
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
    _errorCode = null;
    notifyListeners();

    try {
      final res =
          await _apiService.verifyOtp(_pendingMobile!, otp, role: _selectedRole);
      if (res['status'] == 'success' && res['data'] != null) {
        await _persistAuthSuccess(Map<String, dynamic>.from(res['data']));
        return true;
      } else {
        _errorMessage = res['message'] ?? 'गलत ओटीपी कोड।';
        _status = AuthStatus.error;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _errorMessage = _extractDioError(
        e,
        'ओटीपी सत्यापन विफल हुआ। कृपया पुनः प्रयास करें।',
      );
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  // 3a. Set profile locally from an already-fetched model (no extra API call).
  Future<void> setProfileLocal(SeekerProfileModel profile) async {
    _currentProfile = profile;
    await StorageService.saveProfile(profile);
    notifyListeners();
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
    _pendingMobile = null;
    _errorMessage = null;
    _errorCode = null;
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }
}
