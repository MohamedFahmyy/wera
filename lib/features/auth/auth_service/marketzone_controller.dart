import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/market_zone_model.dart';
import '../providers/auth_provider.dart';

// StateNotifier to manage market zone list
final marketZoneControllerProvider = StateNotifierProvider<
  MarketZoneController,
  AsyncValue<List<MarketZoneModel>>
>((ref) => MarketZoneController(ref));
//final selectMarketZoneProvider = StateProvider<String?>((ref) => null);

final selectMarketZoneProvider = StateProvider<MarketZoneModel?>((ref) => null);

class MarketZoneController
    extends StateNotifier<AsyncValue<List<MarketZoneModel>>> {
  final Ref ref;

  MarketZoneController(this.ref) : super(const AsyncValue.loading()) {
    fetchMarketZones();
  }

  Future<void> fetchMarketZones() async {
    state = const AsyncValue.loading();
    try {
      final response = await ref.read(authRepositoryProvider).marketZone();

      // Print response for debugging
      debugPrint('Market Zones Response: ${response.data}');

      if (response.statusCode == 200) {
        final marketZones =
            (response.data['data']['marketZones'] as List)
                .map((zone) => MarketZoneModel.fromMap(zone))
                .toList();
        state = AsyncValue.data(marketZones);
      }

      // // Extract the marketZones list safely
      // final List zonesList =
      //     response.data['data']['marketZones'] as List? ?? [];

      // final zones =
      //     zonesList
      //         .map((e) => MarketZoneModel.fromMap(e as Map<String, dynamic>))
      //         .toList();

      // state = AsyncValue.data(zones);
    } catch (e, st) {
      debugPrint('Error fetching market zones: $st');
      state = AsyncValue.error(e, st);
    }
  }
}
