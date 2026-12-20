import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_service_providers.dart';

abstract class ProductRepoBase {
  Future<ProductMetadata> getProductsMetaData();
  Future<List<SubCategory>> getSubCategories({required int categoryId});
  Future<Response> addProduct({required Map<String, dynamic> data});
  Future<List<Product>> getProducts({required int? page, required int? limit});
  Future<ProductDetails> getProductDetails({required int productId});
  Future<Response> updateProduct({
    required int productId,
    required Map<String, dynamic> data,
  });
  Future<Response> toggleActiveStatus({required int productId});
}

class ProductRepo implements ProductRepoBase {
  ProductRepo({required this.ref});
  final Ref ref;

  @override
  Future<ProductMetadata> getProductsMetaData() async {
    final response =
        await ref.read(productServiceProvider).getProductsMetaData();
    return ProductMetadata.fromMap(response.data['data']);
  }

  @override
  Future<List<SubCategory>> getSubCategories({required int categoryId}) async {
    final response = await ref
        .read(productServiceProvider)
        .getSubCategories(categoryId: categoryId);
    return (response.data['data']['sub_categories'] as List)
        .map((e) => SubCategory.fromMap(e))
        .toList();
  }

  @override
  Future<Response> addProduct({required Map<String, dynamic> data}) async {
    final response = await ref
        .read(productServiceProvider)
        .addProduct(data: data);
    return response;
  }

  @override
  Future<List<Product>> getProducts({
    required int? page,
    required int? limit,
  }) async {
    final response = await ref
        .read(productServiceProvider)
        .getProducts(page: page, limit: limit);
    return (response.data['data']['products'] as List)
        .map((e) => Product.fromMap(e))
        .toList();
  }

  @override
  Future<ProductDetails> getProductDetails({required int productId}) async {
    final Response response = await ref
        .read(productServiceProvider)
        .getProductDetails(productId: productId);
    return ProductDetails.fromMap(response.data['data']['product']);
  }

  @override
  Future<Response> updateProduct({
    required int productId,
    required Map<String, dynamic> data,
  }) async {
    final Response response = await ref
        .read(productServiceProvider)
        .updateProduct(productId: productId, data: data);
    return response;
  }

  @override
  Future<Response> toggleActiveStatus({required int productId}) async {
    final Response response = await ref
        .read(productServiceProvider)
        .toggleActiveStatus(productId: productId);
    return response;
  }
}
