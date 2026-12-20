class MarketZoneShopModel {
  String? message;
  Data? data;

  MarketZoneShopModel({this.message, this.data});

  MarketZoneShopModel.fromJson(Map<String, dynamic> json) {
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
  MarketZone? marketZone;
  List<Shops>? shops;
  int? totalShops;
  List<Categories>? categories;

  Data({this.marketZone, this.shops, this.totalShops, this.categories});

  Data.fromJson(Map<String, dynamic> json) {
    marketZone = json['marketZone'] != null
        ? MarketZone.fromJson(json['marketZone'])
        : null;
    if (json['shops'] != null) {
      shops = <Shops>[];
      json['shops'].forEach((v) {
        shops!.add(Shops.fromJson(v));
      });
    }
    totalShops = json['total_shops'];
    if (json['categories'] != null) {
      categories = <Categories>[];
      json['categories'].forEach((v) {
        categories!.add(Categories.fromJson(v));
      });
    }
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    if (marketZone != null) {
      data['marketZone'] = marketZone!.toJson();
    }
    if (shops != null) {
      data['shops'] = shops!.map((v) => v.toJson()).toList();
    }
    data['total_shops'] = totalShops;
    if (categories != null) {
      data['categories'] = categories!.map((v) => v.toJson()).toList();
    }
    return data;
  }
}

class MarketZone {
  int? id;
  String? name;
  int? position;
  String? description;
  int? status;
  String? thumbnail;
  int? totalShops;
  List<Shops>? shops;

  MarketZone(
      {this.id,
      this.name,
      this.position,
      this.description,
      this.status,
      this.thumbnail,
      this.totalShops,
      this.shops});

  MarketZone.fromJson(Map<String, dynamic> json) {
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

class Categories {
  int? id;
  String? name;
  String? thumbnail;
  List<SubCategories>? subCategories;

  Categories({this.id, this.name, this.thumbnail, this.subCategories});

  Categories.fromJson(Map<String, dynamic> json) {
    id = json['id'];
    name = json['name'];
    thumbnail = json['thumbnail'];
    if (json['sub_categories'] != null) {
      subCategories = <SubCategories>[];
      json['sub_categories'].forEach((v) {
        subCategories!.add(SubCategories.fromJson(v));
      });
    }
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['id'] = id;
    data['name'] = name;
    data['thumbnail'] = thumbnail;
    if (subCategories != null) {
      data['sub_categories'] = subCategories!.map((v) => v.toJson()).toList();
    }
    return data;
  }
}

class SubCategories {
  int? id;
  String? name;
  String? thumbnail;

  SubCategories({this.id, this.name, this.thumbnail});

  SubCategories.fromJson(Map<String, dynamic> json) {
    id = json['id'];
    name = json['name'];
    thumbnail = json['thumbnail'];
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['id'] = id;
    data['name'] = name;
    data['thumbnail'] = thumbnail;
    return data;
  }
}
