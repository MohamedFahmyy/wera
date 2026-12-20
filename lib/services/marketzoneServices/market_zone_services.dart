// services
import 'package:dio/src/response.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:ready_ecommerce/config/app_constants.dart';
import 'package:ready_ecommerce/services/marketzoneServices/services.dart';
import 'package:ready_ecommerce/utils/api_client.dart';

class MarketZoneService implements MarketZoneServices {
  final Ref ref;

  MarketZoneService(this.ref);

  @override
  Future<Response> getMarketZone() {
    final response = ref.read(apiClientProvider).get(AppConstants.marketZones);
    return response;
  }

  @override
  Future<Response> getMarketZoneShop({required int zoneId}) {
    final response = ref
        .read(apiClientProvider)
        .get("${AppConstants.marketZoneShops}/$zoneId");
    return response;
  }

  @override
  Future<Response> getMarketZoneCategories({
    required int zoneId,
    required int categoryId,
  }) {
    final response = ref
        .read(apiClientProvider)
        .get('${AppConstants.marketZoneCategories}/$categoryId', query: {
      'market_zone': zoneId,
    });
    return response;
  }

  @override
  Future<Response> getShopListByCategoryeId({required int categoryId}) {
    final response = ref
        .read(apiClientProvider)
        .get("${AppConstants.categoryByShopList}/$categoryId");
    return response;
  }
}

final marketZoneServiceProvider =
    Provider<MarketZoneService>((ref) => MarketZoneService(ref));
