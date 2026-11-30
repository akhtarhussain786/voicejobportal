class CityModel {
  final int id;
  final String name;
  final String district;
  final String state;

  CityModel({
    required this.id,
    required this.name,
    required this.district,
    required this.state,
  });

  factory CityModel.fromJson(Map<String, dynamic> json) {
    return CityModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      name: json['name'] ?? '',
      district: json['district'] ?? '',
      state: json['state'] ?? 'Bihar',
    );
  }
}
