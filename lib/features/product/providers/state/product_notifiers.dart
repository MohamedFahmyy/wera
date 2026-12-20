import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_repo_providers.dart';

class ProductMetaDataNotifier
    extends StateNotifier<AsyncValue<ProductMetadata>> {
  final Ref ref;
  ProductMetaDataNotifier(this.ref) : super(const AsyncValue.loading()) {
    getProductsMetaData();
  }

  Future<void> getProductsMetaData() async {
    try {
      state = const AsyncValue.loading();
      final response =
          await ref.read(productMetaDataRepoProvider).getProductsMetaData();
      state = AsyncValue.data(response);
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
    }
  }
}

class SubCategoriesNotifier
    extends StateNotifier<AsyncValue<List<SubCategory>>> {
  final Ref ref;
  SubCategoriesNotifier(this.ref) : super(const AsyncValue.data([]));

  Future<void> getSubCategories({required int categoryId}) async {
    try {
      state = const AsyncValue.loading();
      final response = await ref
          .read(productMetaDataRepoProvider)
          .getSubCategories(categoryId: categoryId);
      state = AsyncValue.data(response);
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
    }
  }
}

class AddProductNotifier extends StateNotifier<AsyncValue<void>> {
  final Ref ref;
  AddProductNotifier(this.ref) : super(const AsyncValue.data(null));

  Future<List<dynamic>> addProduct({required Map<String, dynamic> data}) async {
    try {
      state = const AsyncValue.loading();
      final response = await ref
          .read(productMetaDataRepoProvider)
          .addProduct(data: data);
      state = const AsyncValue.data(null);
      final success = response.statusCode == 200;
      final message = response.data['message'];
      return [success, message];
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
      return [false, error.toString()];
    }
  }
}

class ProductsNotifier extends StateNotifier<AsyncValue<List<Product>>> {
  final Ref ref;
  ProductsNotifier(this.ref) : super(const AsyncValue.loading());

  Future<void> getProducts({required int? page, required int? limit}) async {
    try {
      final response = await ref
          .read(productMetaDataRepoProvider)
          .getProducts(page: page, limit: limit);
      if (page! > 1) {
        state = AsyncValue.data([...state.value!, ...response]);
      } else {
        state = AsyncValue.data(response);
      }
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
    }
  }
}

class ProductDetailsNotifier extends StateNotifier<AsyncValue<ProductDetails>> {
  final Ref ref;

  ProductDetailsNotifier(this.ref) : super(const AsyncValue.loading());

  Future<bool> getProductDetails({required int productId}) async {
    try {
      state = const AsyncValue.loading();
      if (!mounted) return false;
      final response = await ref
          .read(productMetaDataRepoProvider)
          .getProductDetails(productId: productId);
      state = AsyncValue.data(response);
      return true;
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
      return false;
    }
  }
}

class UpdateProductNotifier extends StateNotifier<AsyncValue<void>> {
  final Ref ref;

  UpdateProductNotifier(this.ref) : super(const AsyncValue.data(null));

  Future<List<dynamic>> updateProduct({
    required int productId,
    required Map<String, dynamic> data,
  }) async {
    try {
      state = const AsyncValue.loading();
      final response = await ref
          .read(productMetaDataRepoProvider)
          .updateProduct(productId: productId, data: data);
      state = const AsyncValue.data(null);
      final success = response.statusCode == 200;
      final message = response.data['message'];
      return [success, message];
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
      return [false, error.toString()];
    }
  }
}

class ToggleProductStatusNotifier extends StateNotifier<AsyncValue<void>> {
  final Ref ref;

  ToggleProductStatusNotifier(this.ref) : super(const AsyncValue.data(null));

  Future<List<dynamic>> toggleProductStatus({required int productId}) async {
    try {
      state = const AsyncValue.loading();
      final response = await ref
          .read(productMetaDataRepoProvider)
          .toggleActiveStatus(productId: productId);
      state = const AsyncValue.data(null);

      final success = response.statusCode == 200;
      final message = response.data['message'];
      return [success, message];
    } catch (error) {
      state = AsyncError(error, StackTrace.current);
      return [false, error.toString()];
    }
  }
}
