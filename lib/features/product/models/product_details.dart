import 'dart:convert';

import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';

class ProductDetails {
  final int id;
  final String name;
  final double price;
  final double? discountPrice;
  final int quantity;
  final int code;
  final int minOrderQuantity;
  final String thumbnail;
  final List<AdditionalThumbnail> additionalThumbnails;
  final List<Size> size;
  final List<Color> color;
  final Category category;
  final List<SubCategory> subCategory;
  final Brand? brand;
  final Unit? unit;
  final String shortDescription;
  final String description;
  ProductDetails({
    required this.id,
    required this.name,
    required this.price,
    this.discountPrice,
    required this.quantity,
    required this.code,
    required this.minOrderQuantity,
    required this.thumbnail,
    required this.additionalThumbnails,
    required this.size,
    required this.color,
    required this.category,
    required this.subCategory,
    this.brand,
    required this.unit,
    required this.shortDescription,
    required this.description,
  });

  Map<String, dynamic> toMap() {
    return <String, dynamic>{
      'id': id,
      'name': name,
      'price': price,
      'discountPrice': discountPrice,
      'quantity': quantity,
      'code': code,
      'minOrderQuantity': minOrderQuantity,
      'thumbnail': thumbnail,
      'additionalThumbnails':
          additionalThumbnails.map((x) => x.toMap()).toList(),
      'size': size.map((x) => x.toMap()).toList(),
      'color': color.map((x) => x.toMap()).toList(),
      'cotegory': category.toMap(),
      'subCategory': subCategory.map((x) => x.toMap()).toList(),
      'brand': brand?.toMap(),
      'unit': unit?.toMap(),
      'shortDescription': shortDescription,
      'description': description,
    };
  }

  factory ProductDetails.fromMap(Map<String, dynamic> map) {
    return ProductDetails(
      id: map['id'] as int,
      name: map['name'] as String,
      price: map['price'] as double,
      discountPrice:
          map['discount_price'] != null
              ? map['discount_price'] as double
              : null,
      quantity: map['quantity'] as int,
      code: map['code'] as int,
      minOrderQuantity: map['min_order_quantity'] as int,
      thumbnail: map['thumbnail'] as String,
      additionalThumbnails: List<AdditionalThumbnail>.from(
        (map['additional_thumbnail'] as List<dynamic>).map<AdditionalThumbnail>(
          (x) => AdditionalThumbnail.fromMap(x as Map<String, dynamic>),
        ),
      ),
      size: List<Size>.from(
        (map['sizes'] as List<dynamic>).map<Size>(
          (x) => Size.fromMap(x as Map<String, dynamic>),
        ),
      ),
      color: List<Color>.from(
        (map['colors'] as List<dynamic>).map<Color>(
          (x) => Color.fromMap(x as Map<String, dynamic>),
        ),
      ),
      category: Category.fromMap(map['category'] as Map<String, dynamic>),
      subCategory: List<SubCategory>.from(
        (map['sub_categories'] as List<dynamic>).map<SubCategory>(
          (x) => SubCategory.fromMap(x as Map<String, dynamic>),
        ),
      ),
      brand:
          map['brand'] != null
              ? Brand.fromMap(map['brand'] as Map<String, dynamic>)
              : null,
      unit:
          map['unit'] != null
              ? Unit.fromMap(map['unit'] as Map<String, dynamic>)
              : null,
      shortDescription: map['short_description'] as String,
      description: map['description'] as String,
    );
  }

  String toJson() => json.encode(toMap());

  factory ProductDetails.fromJson(String source) =>
      ProductDetails.fromMap(json.decode(source) as Map<String, dynamic>);
}

class AdditionalThumbnail {
  final int id;
  final String thumbnail;
  AdditionalThumbnail({required this.id, required this.thumbnail});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'thumbnail': thumbnail};
  }

  factory AdditionalThumbnail.fromMap(Map<String, dynamic> map) {
    return AdditionalThumbnail(
      id: map['id'] as int,
      thumbnail: map['thumbnail'] as String,
    );
  }

  String toJson() => json.encode(toMap());

  factory AdditionalThumbnail.fromJson(String source) =>
      AdditionalThumbnail.fromMap(json.decode(source) as Map<String, dynamic>);
}
