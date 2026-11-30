import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import '../models/recruiter_models.dart';
import '../services/api_service.dart';

enum RecruiterLoadState { idle, loading, ready, pending, error }

class RecruiterProvider extends ChangeNotifier {
  final ApiService _api = ApiService();

  RecruiterLoadState _state = RecruiterLoadState.idle;
  String? _error;
  RecruiterProfileModel? _profile;
  RecruiterDashboardStats? _dashboard;
  List<RecruiterJobModel> _jobs = [];
  List<ApplicantModel> _applicants = [];

  RecruiterLoadState get state => _state;
  String? get error => _error;
  RecruiterProfileModel? get profile => _profile;
  RecruiterDashboardStats? get dashboard => _dashboard;
  List<RecruiterJobModel> get jobs => _jobs;
  List<ApplicantModel> get applicants => _applicants;
  bool get isPending => _state == RecruiterLoadState.pending;

  /// Extract a human-readable message from a Dio error, and detect the
  /// "account pending approval" (403) gate so the UI can route accordingly.
  String _handleError(Object e) {
    if (e is DioException && e.response?.data is Map) {
      final data = e.response!.data as Map;
      if (e.response?.statusCode == 403 &&
          data['data'] is Map &&
          (data['data'] as Map)['approval_status'] != null) {
        _state = RecruiterLoadState.pending;
      }
      return data['message']?.toString() ?? 'सर्वर एरर';
    }
    return 'सर्वर से संपर्क नहीं हो पाया। इंटरनेट जाँचें।';
  }

  Future<void> loadDashboard() async {
    _state = RecruiterLoadState.loading;
    _error = null;
    notifyListeners();
    try {
      final results = await Future.wait([
        _api.getRecruiterProfile(),
        _api.getRecruiterDashboard(),
        _api.getRecruiterJobs(),
      ]);
      _profile = results[0] as RecruiterProfileModel?;
      _dashboard = results[1] as RecruiterDashboardStats?;
      _jobs = results[2] as List<RecruiterJobModel>;
      _state = RecruiterLoadState.ready;
    } catch (e) {
      _error = _handleError(e);
      if (_state != RecruiterLoadState.pending) {
        _state = RecruiterLoadState.error;
      }
    }
    notifyListeners();
  }

  Future<void> refreshJobs({String? status}) async {
    try {
      _jobs = await _api.getRecruiterJobs(status: status);
      notifyListeners();
    } catch (e) {
      _error = _handleError(e);
      notifyListeners();
    }
  }

  Future<void> loadApplicants({int? jobId, String? status}) async {
    try {
      _applicants =
          await _api.getRecruiterApplicants(jobId: jobId, status: status);
      notifyListeners();
    } catch (e) {
      _error = _handleError(e);
      notifyListeners();
    }
  }

  /// Returns (success, message).
  Future<(bool, String)> createJob(Map<String, dynamic> data) async {
    try {
      final res = await _api.createRecruiterJob(data);
      final ok = res['status'] == 'success';
      if (ok) {
        await refreshJobs();
        await loadDashboard();
      }
      return (ok, (res['message'] ?? '').toString());
    } catch (e) {
      return (false, _handleError(e));
    }
  }

  Future<(bool, String)> updateJob(int id, Map<String, dynamic> data) async {
    try {
      final res = await _api.updateRecruiterJob(id, data);
      final ok = res['status'] == 'success';
      if (ok) await refreshJobs();
      return (ok, (res['message'] ?? '').toString());
    } catch (e) {
      return (false, _handleError(e));
    }
  }

  Future<bool> setJobStatus(int id, String status) async {
    try {
      final res = await _api.setRecruiterJobStatus(id, status);
      if (res['status'] == 'success') {
        await refreshJobs();
        await loadDashboard();
        return true;
      }
      return false;
    } catch (e) {
      _error = _handleError(e);
      notifyListeners();
      return false;
    }
  }

  Future<bool> deleteJob(int id) async {
    try {
      final res = await _api.deleteRecruiterJob(id);
      if (res['status'] == 'success') {
        _jobs.removeWhere((j) => j.id == id);
        notifyListeners();
        await loadDashboard();
        return true;
      }
      return false;
    } catch (e) {
      _error = _handleError(e);
      notifyListeners();
      return false;
    }
  }

  Future<bool> setApplicantStatus(int applicationId, String status) async {
    try {
      final res = await _api.setApplicantStatus(applicationId, status);
      if (res['status'] == 'success') {
        final idx =
            _applicants.indexWhere((a) => a.applicationId == applicationId);
        if (idx != -1) {
          final old = _applicants[idx];
          _applicants[idx] = ApplicantModel(
            applicationId: old.applicationId,
            status: status,
            appliedAt: old.appliedAt,
            jobId: old.jobId,
            jobTitle: old.jobTitle,
            seekerId: old.seekerId,
            name: old.name,
            mobile: old.mobile,
            age: old.age,
            gender: old.gender,
            city: old.city,
            district: old.district,
            skill: old.skill,
            experienceYears: old.experienceYears,
            expectedSalary: old.expectedSalary,
            availability: old.availability,
            education: old.education,
            prevEmployer: old.prevEmployer,
            hasVehicleTools: old.hasVehicleTools,
          );
        }
        notifyListeners();
        await loadDashboard();
        return true;
      }
      return false;
    } catch (e) {
      _error = _handleError(e);
      notifyListeners();
      return false;
    }
  }

  void reset() {
    _state = RecruiterLoadState.idle;
    _error = null;
    _profile = null;
    _dashboard = null;
    _jobs = [];
    _applicants = [];
    notifyListeners();
  }
}
