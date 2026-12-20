import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/product/product_service/product_service.dart';

final productServiceProvider = Provider<ProductService>((ref) {
  return ProductService(ref: ref);
});
