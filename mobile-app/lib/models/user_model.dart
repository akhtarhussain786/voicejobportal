class UserModel {
  final int id;
  final String mobile;
  final String role;
  final String status;
  final String? email;
  final String? name;

  UserModel({
    required this.id,
    required this.mobile,
    required this.role,
    required this.status,
    this.email,
    this.name,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      mobile: json['mobile'] ?? '',
      role: json['role'] ?? 'seeker',
      status: json['status'] ?? 'active',
      email: json['email'],
      name: json['name'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'mobile': mobile,
      'role': role,
      'status': status,
      'email': email,
      'name': name,
    };
  }
}
