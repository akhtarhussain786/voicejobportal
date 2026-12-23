class ApiConstants {
  // Configurable base URL:
  // - With 'adb reverse tcp:8000 tcp:8000', http://127.0.0.1:8000/api/v1 connects directly via USB!
  // - Over local Wi-Fi: http://192.168.31.120:8000/api/v1
  // - Web (Chrome preview): http://127.0.0.1:8000/api/v1
  // - cPanel Shared Hosting: https://yourdomain.com/backend/api/v1
  static String baseUrl = 'http://127.0.0.1:8000/api/v1';

  // Auth endpoints
  static const String sendOtp = '/auth/send-otp';
  static const String verifyOtp = '/auth/verify-otp';
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String forgotPassword = '/auth/forgot-password';
  static const String resetPassword = '/auth/reset-password';

  // Seeker endpoints
  static const String seekerProfile = '/seeker/profile';
  static const String seekerPhoto = '/seeker/photo';
  static const String seekerApplications = '/seeker/applications';

  // Jobs endpoints
  static const String jobs = '/jobs';
  static String jobDetail(int id) => '/jobs/$id';
  static String applyJob(int id) => '/jobs/$id/apply';

  // Recruiter endpoints
  static const String recruiterProfile = '/recruiter/profile';
  static const String recruiterDashboard = '/recruiter/dashboard';
  static const String recruiterJobs = '/recruiter/jobs';
  static String recruiterJob(int id) => '/recruiter/jobs/$id';
  static String recruiterJobStatus(int id) => '/recruiter/jobs/$id/status';
  static const String recruiterApplicants = '/recruiter/applicants';
  static String recruiterApplicationStatus(int id) =>
      '/recruiter/applications/$id/status';

  // Meta endpoints
  static const String categories = '/categories';
  static const String cities = '/cities';
  static const String deviceToken = '/device/fcm-token';

  // Timeout settings
  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
}
