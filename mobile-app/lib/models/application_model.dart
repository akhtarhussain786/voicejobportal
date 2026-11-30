class ApplicationModel {
  final int applicationId;
  final int jobId;
  final String jobTitle;
  final String jobCity;
  final String? jobDistrict;
  final int salaryMin;
  final int salaryMax;
  final String? categoryName;
  final String? companyName;
  final String status;
  final String appliedAt;

  ApplicationModel({
    required this.applicationId,
    required this.jobId,
    required this.jobTitle,
    required this.jobCity,
    this.jobDistrict,
    this.salaryMin = 0,
    this.salaryMax = 0,
    this.categoryName,
    this.companyName,
    required this.status,
    required this.appliedAt,
  });

  factory ApplicationModel.fromJson(Map<String, dynamic> json) {
    return ApplicationModel(
      applicationId: json['application_id'] is int
          ? json['application_id']
          : int.parse(json['application_id'].toString()),
      jobId: json['job_id'] is int ? json['job_id'] : int.parse(json['job_id'].toString()),
      jobTitle: json['job_title'] ?? 'नौकरी',
      jobCity: json['job_city'] ?? 'बिहार',
      jobDistrict: json['job_district'],
      salaryMin: json['salary_min'] != null ? int.tryParse(json['salary_min'].toString()) ?? 0 : 0,
      salaryMax: json['salary_max'] != null ? int.tryParse(json['salary_max'].toString()) ?? 0 : 0,
      categoryName: json['category_name'],
      companyName: json['company_name'] ?? 'कंपनी',
      status: json['application_status'] ?? json['status'] ?? 'applied',
      appliedAt: json['applied_at'] ?? '',
    );
  }

  String statusHindi() {
    switch (status.toLowerCase()) {
      case 'applied':
        return 'आवेदन भेजा गया';
      case 'shortlisted':
        return 'शॉर्टलिस्ट हुआ (बातचीत के लिए चुना गया)';
      case 'hired':
        return 'नौकरी मिल गई 🎉';
      case 'rejected':
        return 'आवेदन स्वीकार नहीं हुआ';
      default:
        return status;
    }
  }

  String toReadAloudHindi() {
    return 'आपने $companyName में $jobTitle के पद पर आवेदन किया था। अभी स्थिति है: ${statusHindi()}।';
  }
}
