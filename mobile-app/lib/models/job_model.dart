class JobModel {
  final int id;
  final int recruiterId;
  final String title;
  final int categoryId;
  final String? categoryName;
  final String? categorySlug;
  final String? categoryIcon;
  final String description;
  final int vacancies;
  final int salaryMin;
  final int salaryMax;
  final String city;
  final String? district;
  final double experienceRequired;
  final String shift;
  final String? lastDate;
  final String status;
  final bool featured;
  final String? companyName;
  final String? recruiterMobile;

  JobModel({
    required this.id,
    required this.recruiterId,
    required this.title,
    required this.categoryId,
    this.categoryName,
    this.categorySlug,
    this.categoryIcon,
    required this.description,
    this.vacancies = 1,
    this.salaryMin = 0,
    this.salaryMax = 0,
    required this.city,
    this.district,
    this.experienceRequired = 0.0,
    this.shift = 'day',
    this.lastDate,
    this.status = 'active',
    this.featured = false,
    this.companyName,
    this.recruiterMobile,
  });

  factory JobModel.fromJson(Map<String, dynamic> json) {
    return JobModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      recruiterId: json['recruiter_id'] is int
          ? json['recruiter_id']
          : int.parse(json['recruiter_id'].toString()),
      title: json['title'] ?? '',
      categoryId: json['category_id'] is int
          ? json['category_id']
          : int.parse(json['category_id'].toString()),
      categoryName: json['category_name'],
      categorySlug: json['category_slug'],
      categoryIcon: json['category_icon'],
      description: json['description'] ?? '',
      vacancies: json['vacancies'] != null
          ? int.tryParse(json['vacancies'].toString()) ?? 1
          : 1,
      salaryMin: json['salary_min'] != null
          ? int.tryParse(json['salary_min'].toString()) ?? 0
          : 0,
      salaryMax: json['salary_max'] != null
          ? int.tryParse(json['salary_max'].toString()) ?? 0
          : 0,
      city: json['city'] ?? '',
      district: json['district'],
      experienceRequired: json['experience_required'] != null
          ? double.tryParse(json['experience_required'].toString()) ?? 0.0
          : 0.0,
      shift: json['shift'] ?? 'day',
      lastDate: json['last_date'],
      status: json['status'] ?? 'active',
      featured: (json['featured'] == 1 || json['featured'] == true),
      companyName: json['company_name'] ?? 'कंपनी',
      recruiterMobile: json['recruiter_mobile'],
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'recruiter_id': recruiterId,
      'title': title,
      'category_id': categoryId,
      'category_name': categoryName,
      'category_slug': categorySlug,
      'category_icon': categoryIcon,
      'description': description,
      'vacancies': vacancies,
      'salary_min': salaryMin,
      'salary_max': salaryMax,
      'city': city,
      'district': district,
      'experience_required': experienceRequired,
      'shift': shift,
      'last_date': lastDate,
      'status': status,
      'featured': featured ? 1 : 0,
      'company_name': companyName,
      'recruiter_mobile': recruiterMobile,
    };
  }

  /// Construct natural Hindi TTS spoken narration for the job card
  String toReadAloudHindi() {
    final comp = companyName ?? 'कंपनी';
    String salaryText = '';
    if (salaryMin > 0 && salaryMax > 0) {
      salaryText = 'महीने का वेतन $salaryMin से $salaryMax रुपये है।';
    } else if (salaryMax > 0) {
      salaryText = 'महीने का वेतन $salaryMax रुपये तक है।';
    } else {
      salaryText = 'वेतन बातचीत पर तय होगा।';
    }

    String expText = experienceRequired > 0
        ? 'न्यूनतम $experienceRequired साल का अनुभव चाहिए।'
        : 'अनुभव की ज़रूरत नहीं है, नए लोग भी आवेदन कर सकते हैं।';

    return '$title का काम है। कंपनी का नाम $comp है। जगह: $city। $salaryText $expText कुल $vacancies पद खाली हैं। आवेदन करने के लिए स्क्रीन छुएं या हाँ बोलें।';
  }

  String formattedSalary() {
    if (salaryMin > 0 && salaryMax > 0) {
      return '₹$salaryMin - ₹$salaryMax / माह';
    } else if (salaryMax > 0) {
      return '₹$salaryMax तक / माह';
    }
    return 'वेतन बातचीत पर';
  }
}
