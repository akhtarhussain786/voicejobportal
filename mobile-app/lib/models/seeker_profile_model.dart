class SeekerProfileModel {
  final int? id;
  final int? userId;
  final String? name;
  final int? age;
  final String? gender;
  final String? mobile;
  final String? city;
  final String? district;
  final String? skill;
  final double? experienceYears;
  final String? prevEmployer;
  final int? expectedSalary;
  final String? preferredLocation;
  final String? availability;
  final String? education;
  final String? hasVehicleTools;
  final String? photo;

  SeekerProfileModel({
    this.id,
    this.userId,
    this.name,
    this.age,
    this.gender,
    this.mobile,
    this.city,
    this.district,
    this.skill,
    this.experienceYears,
    this.prevEmployer,
    this.expectedSalary,
    this.preferredLocation,
    this.availability,
    this.education,
    this.hasVehicleTools,
    this.photo,
  });

  factory SeekerProfileModel.fromJson(Map<String, dynamic> json) {
    return SeekerProfileModel(
      id: json['id'] != null ? int.tryParse(json['id'].toString()) : null,
      userId: json['user_id'] != null ? int.tryParse(json['user_id'].toString()) : null,
      name: json['name'],
      age: json['age'] != null ? int.tryParse(json['age'].toString()) : null,
      gender: json['gender'],
      mobile: json['mobile'],
      city: json['city'],
      district: json['district'],
      skill: json['skill'],
      experienceYears: json['experience_years'] != null
          ? double.tryParse(json['experience_years'].toString())
          : 0.0,
      prevEmployer: json['prev_employer'],
      expectedSalary: json['expected_salary'] != null
          ? int.tryParse(json['expected_salary'].toString())
          : null,
      preferredLocation: json['preferred_location'],
      availability: json['availability'] ?? 'immediate',
      education: json['education'],
      hasVehicleTools: json['has_vehicle_tools'],
      photo: json['photo'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      if (name != null) 'name': name,
      if (age != null) 'age': age,
      if (gender != null) 'gender': gender,
      if (mobile != null) 'mobile': mobile,
      if (city != null) 'city': city,
      if (district != null) 'district': district,
      if (skill != null) 'skill': skill,
      if (experienceYears != null) 'experience_years': experienceYears,
      if (prevEmployer != null) 'prev_employer': prevEmployer,
      if (expectedSalary != null) 'expected_salary': expectedSalary,
      if (preferredLocation != null) 'preferred_location': preferredLocation,
      if (availability != null) 'availability': availability,
      if (education != null) 'education': education,
      if (hasVehicleTools != null) 'has_vehicle_tools': hasVehicleTools,
    };
  }

  /// Natural Hindi summary of candidate profile for TTS reading
  String toReadAloudHindi() {
    List<String> parts = [];
    if (name != null && name!.isNotEmpty) parts.add('नाम: $name');
    if (skill != null && skill!.isNotEmpty) parts.add('काम: $skill');
    if (experienceYears != null && experienceYears! > 0) {
      parts.add('अनुभव: $experienceYears साल');
    }
    if (city != null && city!.isNotEmpty) parts.add('शहर: $city');
    if (expectedSalary != null && expectedSalary! > 0) {
      parts.add('वेतन: $expectedSalary रुपये प्रति माह');
    }
    if (education != null && education!.isNotEmpty) {
      parts.add('पढ़ाई: $education');
    }
    return parts.join('। ');
  }
}
