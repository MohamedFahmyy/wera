// import 'package:flutter/material.dart';
// import 'package:flutter_riverpod/flutter_riverpod.dart';
// import 'package:ready_ecommerce/models/eCommerce/marketZoneModel/category_model.dart';

// import '../../services/marketzoneServices/market_zone_services.dart';

// class MarketZoneCategoryController
//     extends StateNotifier<AsyncValue<List<Categorys>>> {
//   final Ref ref;
//   MarketZoneCategoryController(this.ref) : super(const AsyncLoading());

//   Future<void> getMarketZoneCategory({required int categoryId}) async {
//     try {
//       final response = await ref
//           .read(marketZoneServiceProvider)
//           .getMarketZoneCategories(categoryId: categoryId);
//       final responseData = response.data['data'];
//       final List<dynamic> data = responseData['categories'] ?? [];

//       List<Categorys> categorys =
//           data.map((category) => Categorys.fromJson(category)).toList();

//       state = AsyncData(categorys);
//     } catch (error, stackTrace) {
//       print(" hello $stackTrace");
//       debugPrint(error.toString());
//     }
//   }
// }

// final marketZoneCategoryControllerProvider = StateNotifierProvider<
//     MarketZoneCategoryController, AsyncValue<List<Categorys>>>((ref) {
//   return MarketZoneCategoryController(ref);
// });
