class MarketZoneModel {
  final int id;
  final String name;

  MarketZoneModel({required this.id, required this.name});

  factory MarketZoneModel.fromMap(Map<String, dynamic> map) {
    return MarketZoneModel(id: map['id'] as int, name: map['name'] as String);
  }
}
