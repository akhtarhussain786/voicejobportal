import 'package:dio/dio.dart';
import '../core/constants/api_constants.dart';
import '../models/application_model.dart';
import '../models/category_model.dart';
import '../models/city_model.dart';
import '../models/job_model.dart';
import '../models/recruiter_models.dart';
import '../models/seeker_profile_model.dart';
import 'storage_service.dart';

class ApiService {
  late final Dio _dio;

  ApiService() {
    final customUrl = StorageService.getServerUrl();
    if (customUrl != null && customUrl.isNotEmpty) {
      ApiConstants.baseUrl = customUrl;
    }

    _dio = Dio(
      BaseOptions(
        baseUrl: ApiConstants.baseUrl,
        connectTimeout: ApiConstants.connectTimeout,
        receiveTimeout: ApiConstants.receiveTimeout,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    );

    // Interceptor to automatically attach JWT Bearer token
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final token = StorageService.getToken();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          return handler.next(options);
        },
        onError: (DioException error, handler) {
          return handler.next(error);
        },
      ),
    );
  }

  // Set custom Base URL at runtime (useful for testing on physical device with PC IP)
  void setBaseUrl(String url) {
    _dio.options.baseUrl = url;
    ApiConstants.baseUrl = url;
    StorageService.saveServerUrl(url);
  }

  // 1. Send OTP (role: 'seeker' or 'recruiter')
  Future<Map<String, dynamic>> sendOtp(String mobile,
      {String role = 'seeker'}) async {
    final response = await _dio.post(
      ApiConstants.sendOtp,
      data: {'mobile': mobile, 'role': role},
    );
    return response.data;
  }

  // 2. Verify OTP
  Future<Map<String, dynamic>> verifyOtp(String mobile, String otp,
      {String role = 'seeker'}) async {
    final response = await _dio.post(
      ApiConstants.verifyOtp,
      data: {'mobile': mobile, 'otp': otp, 'role': role},
    );
    return response.data;
  }

  // 2b. Login with Mobile/Email + Password
  Future<Map<String, dynamic>> loginWithPassword(
      String identifier, String password) async {
    final response = await _dio.post(
      ApiConstants.login,
      data: {'identifier': identifier, 'password': password},
    );
    return response.data;
  }

  // 2c. Register New User + Profile
  Future<Map<String, dynamic>> registerUser(
      Map<String, dynamic> payload) async {
    final response = await _dio.post(
      ApiConstants.register,
      data: payload,
    );
    return response.data;
  }

  // 2d. Forgot Password - Request OTP
  Future<Map<String, dynamic>> forgotPassword(String identifier) async {
    final response = await _dio.post(
      ApiConstants.forgotPassword,
      data: {'identifier': identifier},
    );
    return response.data;
  }

  // 2e. Reset Password with OTP
  Future<Map<String, dynamic>> resetPassword(
      String identifier, String otp, String newPassword) async {
    final response = await _dio.post(
      ApiConstants.resetPassword,
      data: {
        'identifier': identifier,
        'otp': otp,
        'new_password': newPassword,
      },
    );
    return response.data;
  }

  // 3. Get Seeker Profile
  Future<SeekerProfileModel?> getProfile() async {
    try {
      final response = await _dio.get(ApiConstants.seekerProfile);
      if (response.data['status'] == 'success' && response.data['data'] != null) {
        return SeekerProfileModel.fromJson(response.data['data']);
      }
      return null;
    } catch (_) {
      return null;
    }
  }

  // 4. Update Seeker Profile
  Future<SeekerProfileModel?> updateProfile(Map<String, dynamic> data) async {
    final response = await _dio.put(
      ApiConstants.seekerProfile,
      data: data,
    );
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      return SeekerProfileModel.fromJson(response.data['data']);
    }
    return null;
  }

  // 5. Get Filtered Jobs
  Future<List<JobModel>> getJobs({
    String? skill,
    String? city,
    String? district,
    int? salaryMin,
    int page = 1,
    int perPage = 20,
  }) async {
    final queryParams = <String, dynamic>{
      'page': page,
      'per_page': perPage,
    };
    if (skill != null && skill.isNotEmpty) queryParams['skill'] = skill;
    if (city != null && city.isNotEmpty) queryParams['city'] = city;
    if (district != null && district.isNotEmpty) queryParams['district'] = district;
    if (salaryMin != null && salaryMin > 0) queryParams['salary'] = salaryMin;

    final response = await _dio.get(
      ApiConstants.jobs,
      queryParameters: queryParams,
    );

    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final items = response.data['data']['items'] as List<dynamic>? ?? [];
      return items.map((j) => JobModel.fromJson(j)).toList();
    }
    return [];
  }

  // 6. Get Job Detail
  Future<JobModel?> getJobDetail(int id) async {
    final response = await _dio.get(ApiConstants.jobDetail(id));
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      return JobModel.fromJson(response.data['data']);
    }
    return null;
  }

  // 7. Apply to Job
  Future<Map<String, dynamic>> applyJob(int id) async {
    final response = await _dio.post(ApiConstants.applyJob(id));
    return response.data;
  }

  // 8. Get Seeker Applications
  Future<List<ApplicationModel>> getSeekerApplications() async {
    final response = await _dio.get(ApiConstants.seekerApplications);
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final apps = response.data['data']['applications'] as List<dynamic>? ?? [];
      return apps.map((a) => ApplicationModel.fromJson(a)).toList();
    }
    return [];
  }

  // 9. Categories
  Future<List<CategoryModel>> getCategories() async {
    final response = await _dio.get(ApiConstants.categories);
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final list = response.data['data']['categories'] as List<dynamic>? ?? [];
      return list.map((c) => CategoryModel.fromJson(c)).toList();
    }
    return [];
  }

  // 10. Cities
  Future<List<CityModel>> getCities() async {
    final response = await _dio.get(ApiConstants.cities);
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final list = response.data['data']['cities'] as List<dynamic>? ?? [];
      return list.map((c) => CityModel.fromJson(c)).toList();
    }
    return [];
  }

  // ---------------------------------------------------------------------------
  // Recruiter endpoints
  // ---------------------------------------------------------------------------

  Future<RecruiterProfileModel?> getRecruiterProfile() async {
    final response = await _dio.get(ApiConstants.recruiterProfile);
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      return RecruiterProfileModel.fromJson(response.data['data']);
    }
    return null;
  }

  Future<RecruiterDashboardStats?> getRecruiterDashboard() async {
    final response = await _dio.get(ApiConstants.recruiterDashboard);
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      return RecruiterDashboardStats.fromJson(response.data['data']);
    }
    return null;
  }

  Future<List<RecruiterJobModel>> getRecruiterJobs({String? status}) async {
    final response = await _dio.get(
      ApiConstants.recruiterJobs,
      queryParameters: (status != null && status.isNotEmpty)
          ? {'status': status}
          : null,
    );
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final items = response.data['data']['items'] as List<dynamic>? ?? [];
      return items.map((j) => RecruiterJobModel.fromJson(j)).toList();
    }
    return [];
  }

  Future<Map<String, dynamic>> createRecruiterJob(
      Map<String, dynamic> data) async {
    final response = await _dio.post(ApiConstants.recruiterJobs, data: data);
    return response.data;
  }

  Future<Map<String, dynamic>> updateRecruiterJob(
      int id, Map<String, dynamic> data) async {
    final response = await _dio.put(ApiConstants.recruiterJob(id), data: data);
    return response.data;
  }

  Future<Map<String, dynamic>> setRecruiterJobStatus(
      int id, String status) async {
    final response = await _dio.post(
      ApiConstants.recruiterJobStatus(id),
      data: {'status': status},
    );
    return response.data;
  }

  Future<Map<String, dynamic>> deleteRecruiterJob(int id) async {
    final response = await _dio.delete(ApiConstants.recruiterJob(id));
    return response.data;
  }

  Future<List<ApplicantModel>> getRecruiterApplicants({
    int? jobId,
    String? status,
  }) async {
    final query = <String, dynamic>{};
    if (jobId != null) query['job_id'] = jobId;
    if (status != null && status.isNotEmpty) query['status'] = status;

    final response = await _dio.get(
      ApiConstants.recruiterApplicants,
      queryParameters: query.isEmpty ? null : query,
    );
    if (response.data['status'] == 'success' && response.data['data'] != null) {
      final items = response.data['data']['items'] as List<dynamic>? ?? [];
      return items.map((a) => ApplicantModel.fromJson(a)).toList();
    }
    return [];
  }

  Future<Map<String, dynamic>> setApplicantStatus(
      int applicationId, String status) async {
    final response = await _dio.post(
      ApiConstants.recruiterApplicationStatus(applicationId),
      data: {'status': status},
    );
    return response.data;
  }
}
