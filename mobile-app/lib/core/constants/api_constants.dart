import 'package:flutter/foundation.dart';

class ApiConstants {
  // Configurable base URL:
  // - Web (Chrome preview): http://127.0.0.1:8000/api/v1
  // - Android Emulator: http://10.0.2.2:8000/api/v1
  // - Physical Android device: change to LAN IP e.g. http://192.168.1.10:8000/api/v1
  // - cPanel Shared Hosting: https://yourdomain.com/backend/api/v1
  static String baseUrl = kIsWeb
      ? 'http://127.0.0.1:8000/api/v1'
      : 'http://10.0.2.2:8000/api/v1';

  // Auth endpoints
  static const String sendOtp = '/auth/send-otp';
  static const String verifyOtp = '/auth/verify-otp';

  // Seeker endpoints
  static const String seekerProfile = '/seeker/profile';
  static const String seekerPhoto = '/seeker/photo';
  static const String seekerApplications = '/seeker/applications';

  // Jobs endpoints
  static const String jobs = '/jobs';
  static String jobDetail(int id) => '/jobs/$id';
  static String applyJob(int id) => '/jobs/$id/apply';

  // Meta endpoints
  static const String categories = '/categories';
  static const String cities = '/cities';
  static const String deviceToken = '/device/fcm-token';

  // Timeout settings
  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
}
