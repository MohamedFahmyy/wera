// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'dart:convert';

import 'package:ready_ecommerce/models/eCommerce/category/category.dart';

import '../market_zone_shop.dart';

class MarketState {
  final bool isLoading;
  final List<Category> categories;
  final List<Shops> shops;
  final String? error;

  const MarketState({
    this.isLoading = false,
    this.categories = const [],
    this.shops = const [],
    this.error,
  });

  MarketState copyWith({
    bool? isLoading,
    List<Category>? categories,
    List<Shops>? shops,
    String? error,
  }) {
    return MarketState(
      isLoading: isLoading ?? this.isLoading,
      categories: categories ?? this.categories,
      shops: shops ?? this.shops,
      error: error ?? this.error,
    );
  }

  factory MarketState.fromMap(Map<String, dynamic> map) {
    return MarketState(
      isLoading: map['isLoading'] as bool,
      categories: List<Category>.from(
        (map['category'] as List<dynamic>).map<Category>(
          (x) => Category.fromMap(x as Map<String, dynamic>),
        ),
      ),
      shops: List<Shops>.from(
        (map['shops'] as List<dynamic>).map<Shops>(
          (x) => Shops.fromJson(x as Map<String, dynamic>),
        ),
      ),
      error: map['error'] != null ? map['error'] as String : null,
    );
  }

  // String toJson() => json.encode(toMap());

  factory MarketState.fromJson(String source) =>
      MarketState.fromMap(json.decode(source) as Map<String, dynamic>);

  @override
  String toString() {
    return 'MarketState(isLoading: $isLoading, category: $categories, shops: $shops, error: $error)';
  }

  // @override
  // bool operator ==(covariant MarketState other) {
  //   if (identical(this, other)) return true;

  //   return other.isLoading == isLoading &&
  //       listEquals(other.categories, categories) &&
  //       listEquals(other.shops, shops) &&
  //       other.error == error;
  // }

  @override
  int get hashCode {
    return isLoading.hashCode ^
        categories.hashCode ^
        shops.hashCode ^
        error.hashCode;
  }
}
