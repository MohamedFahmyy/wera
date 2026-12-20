import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/state/product_notifiers.dart';

final productMetaDataNotifierProvider =
    StateNotifierProvider<ProductMetaDataNotifier, AsyncValue<ProductMetadata>>(
      (ref) => ProductMetaDataNotifier(ref),
    );

final subCategoriesNotifierProvider =
    StateNotifierProvider<SubCategoriesNotifier, AsyncValue<List<SubCategory>>>(
      (ref) => SubCategoriesNotifier(ref),
    );

final addProductNotifierProvider =
    StateNotifierProvider<AddProductNotifier, AsyncValue<void>>(
      (ref) => AddProductNotifier(ref),
    );

final getProductsNotifierProvider =
    StateNotifierProvider<ProductsNotifier, AsyncValue<List<Product>>>(
      (ref) => ProductsNotifier(ref),
    );

final getProductDetailsNotifierProvider =
    StateNotifierProvider<ProductDetailsNotifier, AsyncValue<ProductDetails>>((
      ref,
    ) {
      return ProductDetailsNotifier(ref);
    });

final updateProductNotifierProvider =
    StateNotifierProvider.autoDispose<UpdateProductNotifier, AsyncValue<void>>(
      (ref) => UpdateProductNotifier(ref),
    );

final toggleProductStatusNotifierProvider =
    StateNotifierProvider<ToggleProductStatusNotifier, AsyncValue<void>>(
      (ref) => ToggleProductStatusNotifier(ref),
    );
