import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:ready_ecommerce/models/eCommerce/marketZoneModel/market_zone_model.dart';
import 'package:ready_ecommerce/services/marketzoneServices/market_zone_services.dart';

class MarketZoneController
    extends StateNotifier<AsyncValue<List<MarketZones>>> {
  final Ref ref;
  MarketZoneController(this.ref) : super(const AsyncLoading());

  Future<void> getMarketZones() async {
    try {
      final response =
          await ref.read(marketZoneServiceProvider).getMarketZone();
      final List<dynamic> data = response.data['data']['marketZones'];
      List<MarketZones> marketZones =
          data.map((marketZone) => MarketZones.fromJson(marketZone)).toList();
      state = AsyncData(marketZones);
      // List<MarketZoneModel> marketZones = data
      //     .map((marketZone) => MarketZoneModel.fromJson(marketZone))
      //     .toList();
      // state = AsyncData(marketZones);
    } catch (error, stackTrace) {
      debugPrint(error.toString());
      state = AsyncError(error.toString(), stackTrace);
    }
  }
}

final marketZoneControllerProvider =
    StateNotifierProvider<MarketZoneController, AsyncValue<List<MarketZones>>>(
        (ref) => MarketZoneController(ref));
