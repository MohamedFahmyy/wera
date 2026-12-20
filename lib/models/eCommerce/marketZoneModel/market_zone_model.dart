class MarketZoneModel {
  String? message;
  Data? data;

  MarketZoneModel({this.message, this.data});

  MarketZoneModel.fromJson(Map<String, dynamic> json) {
    message = json['message'];
    data = json['data'] != null ? Data.fromJson(json['data']) : null;
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['message'] = message;
    if (this.data != null) {
      data['data'] = this.data!.toJson();
    }
    return data;
  }
}

class Data {
  int? total;
  List<MarketZones>? marketZones;

  Data({this.total, this.marketZones});

  Data.fromJson(Map<String, dynamic> json) {
    total = json['total'];
    if (json['marketZones'] != null) {
      marketZones = <MarketZones>[];
      json['marketZones'].forEach((v) {
        marketZones!.add(MarketZones.fromJson(v));
      });
    }
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['total'] = total;
    if (marketZones != null) {
      data['marketZones'] = marketZones!.map((v) => v.toJson()).toList();
    }
    return data;
  }
}

class MarketZones {
  int? id;
  String? name;
  int? position;
  String? description;
  int? status;
  String? thumbnail;
  int? totalShops;
  List<Shops>? shops;

  MarketZones(
      {this.id,
      this.name,
      this.position,
      this.description,
      this.status,
      this.thumbnail,
      this.totalShops,
      this.shops});

  MarketZones.fromJson(Map<String, dynamic> json) {
    id = json['id'];
    name = json['name'];
    position = json['position'];
    description = json['description'];
    status = json['status'];
    thumbnail = json['thumbnail'];
    totalShops = json['total_shops'];
    if (json['shops'] != null) {
      shops = <Shops>[];
      json['shops'].forEach((v) {
        shops!.add(Shops.fromJson(v));
      });
    }
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['id'] = id;
    data['name'] = name;
    data['position'] = position;
    data['description'] = description;
    data['status'] = status;
    data['thumbnail'] = thumbnail;
    data['total_shops'] = totalShops;
    if (shops != null) {
      data['shops'] = shops!.map((v) => v.toJson()).toList();
    }
    return data;
  }
}

class Shops {
  int? id;
  String? name;
  String? logo;
  String? banner;
  int? totalProducts;
  int? totalCategories;
  double? rating;
  String? shopStatus;
  String? marketZone;
  String? totalReviews;

  Shops(
      {this.id,
      this.name,
      this.logo,
      this.banner,
      this.totalProducts,
      this.totalCategories,
      this.rating,
      this.shopStatus,
      this.marketZone,
      this.totalReviews});

  Shops.fromJson(Map<String, dynamic> json) {
    id = json['id'];
    name = json['name'];
    logo = json['logo'];
    banner = json['banner'];
    totalProducts = json['total_products'];
    totalCategories = json['total_categories'];
    rating = json['rating'];
    shopStatus = json['shop_status'];
    marketZone = json['market_zone'];
    totalReviews = json['total_reviews'];
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['id'] = id;
    data['name'] = name;
    data['logo'] = logo;
    data['banner'] = banner;
    data['total_products'] = totalProducts;
    data['total_categories'] = totalCategories;
    data['rating'] = rating;
    data['shop_status'] = shopStatus;
    data['market_zone'] = marketZone;
    data['total_reviews'] = totalReviews;
    return data;
  }
}
