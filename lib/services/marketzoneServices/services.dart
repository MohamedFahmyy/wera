import 'package:dio/dio.dart';

abstract class MarketZoneServices {
  Future<Response> getMarketZone();
  Future<Response> getMarketZoneShop({required int zoneId});
  Future<Response> getMarketZoneCategories({
    required int zoneId,
    required int categoryId,
  });
  Future<Response> getShopListByCategoryeId({required int categoryId});
}
