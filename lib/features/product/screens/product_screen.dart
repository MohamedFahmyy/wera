import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_notifers_provider.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/product_card.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';

class ProductsScreen extends ConsumerStatefulWidget {
  const ProductsScreen({super.key});

  @override
  ConsumerState<ProductsScreen> createState() => _ProductsScreenState();
}

class _ProductsScreenState extends ConsumerState<ProductsScreen> {
  final int _limit = 20;
  int _page = 1;
  bool _hasMoreProducts = true;
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
      _loadProducts();
    });

    _scrollController.addListener(() {
      if (_scrollController.position.pixels ==
          _scrollController.position.maxScrollExtent) {
        if (_hasMoreProducts) {
          _page++;
          _loadProducts();
        }
      }
    });
  }

  Future<void> _loadProducts() async {
    if (!_hasMoreProducts) return;
    await ref
        .read(getProductsNotifierProvider.notifier)
        .getProducts(limit: _limit, page: _page);
    final products = ref.read(getProductsNotifierProvider).value;

    if (products!.length < _limit || products.length % _limit != 0) {
      _hasMoreProducts = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title:  Text(S.of(context).prodcuts)),
      body: Column(
        children: [
          Gap(5.h),
          Flexible(flex: 1, fit: FlexFit.tight, child: _buildHeaderWidget()),
          Flexible(flex: 9, fit: FlexFit.tight, child: _buildProductsList()),
        ],
      ),
    );
  }

  Widget _buildHeaderWidget() {
    return Container(
      color: colors(ContextLess.context).containerColor,
      padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 8.h),
      width: double.infinity,
      child: Row(
        children: [
          const Spacer(),
          Consumer(
            builder: (context, ref, _) {
              final productMetaDataState = ref.watch(
                productMetaDataNotifierProvider,
              );
              return productMetaDataState.map(
                data: (data) {
                  return GestureDetector(
                    onTap:
                        () => GoRouter.of(context).pushNamed(
                          Routes.addProductScreen,
                          extra: {
                            'metaData': data.value,
                            'productDetails': null,
                          },
                        ),
                    child: Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: 8.w,
                        vertical: 8.h,
                      ),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(8.r),
                        border: Border.all(
                          color: colors(ContextLess.context).primaryColor!,
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.add,
                            size: 18.sp,
                            color: colors(ContextLess.context).primaryColor,
                          ),
                          const Gap(5),
                          Text(
                            S.of(ContextLess.context).addProduct,
                            style: AppTextStyle(
                              context: ContextLess.context,
                            ).text12B700.copyWith(
                              fontWeight: FontWeight.w400,
                              color: colors(ContextLess.context).primaryColor,
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                },
                error: (error) => Text(error.toString()),
                loading: (loading) => const CircularProgressIndicator(),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildProductsList() {
    return Consumer(
      builder: (context, ref, _) {
        final productNotiferProvider = ref.watch(getProductsNotifierProvider);
        return productNotiferProvider.when(
          data:
              (products) =>
                  products.isEmpty
                      ?  Text(S.of(context).noProducts)
                      : RefreshIndicator(
                        onRefresh: () async {
                          _page = 1;
                          _hasMoreProducts = true;
                          ref
                              .read(getProductsNotifierProvider.notifier)
                              .getProducts(limit: _limit, page: _page);
                        },
                        child: ListView.builder(
                          controller: _scrollController,
                          padding: EdgeInsets.symmetric(
                            horizontal: 16.w,
                            vertical: 12.h,
                          ),
                          shrinkWrap: true,
                          itemCount: products.length,
                          itemBuilder: (context, index) {
                            return Padding(
                              padding: EdgeInsets.only(bottom: 5.h),
                              child: ProductCard(
                                product: products[index],
                                onTapEdit: () async {
                                  if (!ref.read(singleTapProvider)) {
                                    ref.read(singleTapProvider.notifier).state =
                                        true;
                                    await ref
                                        .read(
                                          getProductDetailsNotifierProvider
                                              .notifier,
                                        )
                                        .getProductDetails(
                                          productId: products[index].id,
                                        )
                                        .then((v) {
                                          ref
                                              .read(singleTapProvider.notifier)
                                              .state = false;
                                          if (ref.read(
                                                getProductDetailsNotifierProvider,
                                              )
                                              is AsyncData) {
                                            GoRouter.of(context).pushNamed(
                                              Routes.addProductScreen,
                                              extra: {
                                                'metaData':
                                                    ref
                                                        .read(
                                                          productMetaDataNotifierProvider,
                                                        )
                                                        .value,
                                                'productDetails':
                                                    ref
                                                        .read(
                                                          getProductDetailsNotifierProvider,
                                                        )
                                                        .value,
                                              },
                                            );
                                          }
                                        });
                                  }
                                },
                              ),
                            );
                          },
                        ),
                      ),
          error: (error, stackTrace) => Text(error.toString()),
          loading: () => const Center(child: CircularProgressIndicator()),
        );
      },
    );
  }
}

final singleTapProvider = StateProvider((ref) => false);
