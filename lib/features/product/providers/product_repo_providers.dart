import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/product/repositories/product_repo.dart';

final productMetaDataRepoProvider = Provider<ProductRepo>((ref) {
  return ProductRepo(ref: ref);
});
