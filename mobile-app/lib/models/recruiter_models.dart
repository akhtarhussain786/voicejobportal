// Models for the recruiter experience in the mobile app.

int _toInt(dynamic v, [int fallback = 0]) {
  if (v == null) return fallback;
  if (v is int) return v;
  if (v is double) return v.toInt();
  return int.tryParse(v.toString()) ?? fallback;
}

double _toDouble(dynamic v, [double fallback = 0.0]) {
  if (v == null) return fallback;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString()) ?? fallback;
}

class RecruiterProfileModel {
  final int userId;
  final String company;
  final String contactPerson;
  final String mobile;
  final String? email;
  final String approvalStatus;

  RecruiterProfileModel({
    required this.userId,
    required this.company,
    required this.contactPerson,
    required this.mobile,
    this.email,
    required this.approvalStatus,
  });

  bool get isApproved => approvalStatus == 'approved';

  factory RecruiterProfileModel.fromJson(Map<String, dynamic> json) {
    return RecruiterProfileModel(
      userId: _toInt(json['user_id']),
      company: (json['company'] ?? '').toString(),
      contactPerson: (json['contact_person'] ?? '').toString(),
      mobile: (json['mobile'] ?? '').toString(),
      email: json['email']?.toString(),
      approvalStatus: (json['approval_status'] ?? 'pending').toString(),
    );
  }
}

class RecruiterDashboardStats {
  final int totalJobs;
  final int activeJobs;
  final int pendingJobs;
  final int pausedJobs;
  final int closedJobs;
  final int totalVacancies;
  final int activeVacancies;

  final int totalApplicants;
  final int appliedCount;
  final int shortlistedCount;
  final int hiredCount;
  final int rejectedCount;

  RecruiterDashboardStats({
    required this.totalJobs,
    required this.activeJobs,
    required this.pendingJobs,
    required this.pausedJobs,
    required this.closedJobs,
    required this.totalVacancies,
    required this.activeVacancies,
    required this.totalApplicants,
    required this.appliedCount,
    required this.shortlistedCount,
    required this.hiredCount,
    required this.rejectedCount,
  });

  factory RecruiterDashboardStats.fromJson(Map<String, dynamic> json) {
    final jobs = (json['jobs'] ?? {}) as Map<String, dynamic>;
    final pipe = (json['pipeline'] ?? {}) as Map<String, dynamic>;
    return RecruiterDashboardStats(
      totalJobs: _toInt(jobs['total_jobs']),
      activeJobs: _toInt(jobs['active_jobs']),
      pendingJobs: _toInt(jobs['pending_jobs']),
      pausedJobs: _toInt(jobs['paused_jobs']),
      closedJobs: _toInt(jobs['closed_jobs']),
      totalVacancies: _toInt(jobs['total_vacancies']),
      activeVacancies: _toInt(jobs['active_vacancies']),
      totalApplicants: _toInt(pipe['total_applicants']),
      appliedCount: _toInt(pipe['applied_count']),
      shortlistedCount: _toInt(pipe['shortlisted_count']),
      hiredCount: _toInt(pipe['hired_count']),
      rejectedCount: _toInt(pipe['rejected_count']),
    );
  }
}

class RecruiterJobModel {
  final int id;
  final String title;
  final int categoryId;
  final String? categoryName;
  final String description;
  final int vacancies;
  final int salaryMin;
  final int salaryMax;
  final String city;
  final String? district;
  final double experienceRequired;
  final String shift;
  final String status;
  final int applicantsCount;

  RecruiterJobModel({
    required this.id,
    required this.title,
    required this.categoryId,
    this.categoryName,
    required this.description,
    required this.vacancies,
    required this.salaryMin,
    required this.salaryMax,
    required this.city,
    this.district,
    required this.experienceRequired,
    required this.shift,
    required this.status,
    required this.applicantsCount,
  });

  factory RecruiterJobModel.fromJson(Map<String, dynamic> json) {
    return RecruiterJobModel(
      id: _toInt(json['id']),
      title: (json['title'] ?? '').toString(),
      categoryId: _toInt(json['category_id']),
      categoryName: json['category_name']?.toString(),
      description: (json['description'] ?? '').toString(),
      vacancies: _toInt(json['vacancies'], 1),
      salaryMin: _toInt(json['salary_min']),
      salaryMax: _toInt(json['salary_max']),
      city: (json['city'] ?? '').toString(),
      district: json['district']?.toString(),
      experienceRequired: _toDouble(json['experience_required']),
      shift: (json['shift'] ?? 'day').toString(),
      status: (json['status'] ?? 'active').toString(),
      applicantsCount: _toInt(json['applicants_count']),
    );
  }
}

class ApplicantModel {
  final int applicationId;
  final String status;
  final String? appliedAt;
  final int jobId;
  final String jobTitle;
  final int seekerId;
  final String name;
  final String? mobile;
  final int? age;
  final String? gender;
  final String? city;
  final String? district;
  final String? skill;
  final double experienceYears;
  final int? expectedSalary;
  final String? availability;
  final String? education;
  final String? prevEmployer;
  final String? hasVehicleTools;

  ApplicantModel({
    required this.applicationId,
    required this.status,
    this.appliedAt,
    required this.jobId,
    required this.jobTitle,
    required this.seekerId,
    required this.name,
    this.mobile,
    this.age,
    this.gender,
    this.city,
    this.district,
    this.skill,
    required this.experienceYears,
    this.expectedSalary,
    this.availability,
    this.education,
    this.prevEmployer,
    this.hasVehicleTools,
  });

  factory ApplicantModel.fromJson(Map<String, dynamic> json) {
    return ApplicantModel(
      applicationId: _toInt(json['application_id']),
      status: (json['application_status'] ?? 'applied').toString(),
      appliedAt: json['applied_at']?.toString(),
      jobId: _toInt(json['job_id']),
      jobTitle: (json['job_title'] ?? '').toString(),
      seekerId: _toInt(json['seeker_id']),
      name: (json['seeker_name'] ?? 'उम्मीदवार').toString(),
      mobile: (json['seeker_profile_mobile'] ?? json['seeker_user_mobile'])
          ?.toString(),
      age: json['age'] == null ? null : _toInt(json['age']),
      gender: json['gender']?.toString(),
      city: json['seeker_city']?.toString(),
      district: json['seeker_district']?.toString(),
      skill: json['seeker_skill']?.toString(),
      experienceYears: _toDouble(json['experience_years']),
      expectedSalary:
          json['expected_salary'] == null ? null : _toInt(json['expected_salary']),
      availability: json['availability']?.toString(),
      education: json['education']?.toString(),
      prevEmployer: json['prev_employer']?.toString(),
      hasVehicleTools: json['has_vehicle_tools']?.toString(),
    );
  }
}
