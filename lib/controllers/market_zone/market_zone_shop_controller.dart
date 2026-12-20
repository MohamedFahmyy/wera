import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:ready_ecommerce/controllers/eCommerce/category/category_controller.dart';
import 'package:ready_ecommerce/models/eCommerce/category/category.dart';

import '../../models/eCommerce/marketZoneModel/marketZoneState/market_zone_state.dart';
import '../../models/eCommerce/marketZoneModel/market_zone_shop.dart';
import '../../services/marketzoneServices/market_zone_services.dart';

class MarketNotifier extends StateNotifier<MarketState> {
  final Ref ref;
  MarketNotifier(this.ref) : super(const MarketState());

  Future<void> getMarketShopZones({required int zoneId}) async {
    state = state.copyWith(isLoading: true);

    try {
      final response = await ref
          .read(marketZoneServiceProvider)
          .getMarketZoneShop(zoneId: zoneId);
      final categoriesJson =
          response.data['data']['categories'] as List<dynamic>;
      final shopsJson = response.data['data']['shops'] as List<dynamic>;

      final categories = categoriesJson
          .map((e) => Category.fromMap(e as Map<String, dynamic>))
          .toList();

      final shops = shopsJson
          .map((e) => Shops.fromJson(e as Map<String, dynamic>))
          .toList();

      // final categoriesJson = response.data['data']['categories'];
      // final shopsJson = response.data['data']['shops'];
      // final categories =
      //     categoriesJson.map((e) => Categories.fromJson(e)).toList();
      // print("hello $categories");
      // final shops = shopsJson.map((e) => Shops.fromJson(e)).toList();

      state = state.copyWith(
        isLoading: false,
        categories: categories,
        shops: shops,
        error: null,
      );
    } catch (e, stackTrace) {
      debugPrint("Error $stackTrace");
      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }

  /// দ্বিতীয় API (zoneId + categoryId দিয়ে) → শুধু shop list আনবে
  Future<void> fetchByCategory(int zoneId, int categoryId) async {
    state = state.copyWith(isLoading: true);

    try {
      final response = await ref
          .read(marketZoneServiceProvider)
          .getMarketZoneCategories(zoneId: zoneId, categoryId: categoryId);

      // final shops = response.data['data']['shops'];
      // final shop = shops.map((e) => Shops.fromJson(e)).toList();
      final shopsJson = response.data['data']['shops'] as List<dynamic>;
      final shop = shopsJson
          .map((e) => Shops.fromJson(e as Map<String, dynamic>))
          .toList();

      state = state.copyWith(
        isLoading: false,
        shops: shop,
        error: null,
      );
    } catch (e, stackTrace) {
      debugPrint("Error $stackTrace");
      debugPrint(e.toString());

      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }

  // three api call
  Future<void> fetchShopListByCategory(int categoryId) async {
    state = state.copyWith(isLoading: true);

    try {
      final response = await ref
          .read(marketZoneServiceProvider)
          .getShopListByCategoryeId(categoryId: categoryId);

      final shopsJson = response.data['data']['shops'] as List<dynamic>;
      final shop = shopsJson
          .map((e) => Shops.fromJson(e as Map<String, dynamic>))
          .toList();

      state = state.copyWith(
        isLoading: false,
        shops: shop,
        error: null,
        categories: ref.watch(categoryControllerProvider).value,
      );
    } catch (e, stackTrace) {
      debugPrint("Error $stackTrace");
      debugPrint(e.toString());

      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }
}

final marketZoneShopControllerProvider =
    StateNotifierProvider<MarketNotifier, MarketState>(
        (ref) => MarketNotifier(ref));
