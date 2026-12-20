import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_staggered_animations/flutter_staggered_animations.dart';
import 'package:ready_ecommerce/config/app_color.dart';
import 'package:ready_ecommerce/controllers/eCommerce/category/category_controller.dart';
import 'package:ready_ecommerce/generated/l10n.dart';
import 'package:ready_ecommerce/views/eCommerce/home/components/category_card.dart';
import 'package:ready_ecommerce/views/eCommerce/products/layouts/product_details_layout.dart';

import '../../marketzoneshop/market_zone_shop.dart';

class EcommerceCategoriesLayout extends ConsumerWidget {
  const EcommerceCategoriesLayout({
    super.key,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    int columnCount = 4;
    bool isDark =
        Theme.of(context).scaffoldBackgroundColor == EcommerceAppColor.black;
    return LoadingWrapperWidget(
      isLoading: ref.watch(subCategoryControllerProvider),
      child: Scaffold(
        appBar: AppBar(
          title:  Text(S.of(context).allCategories),
          toolbarHeight: 80.h,
        ),
        backgroundColor:
            isDark ? EcommerceAppColor.black : EcommerceAppColor.offWhite,
        body: Consumer(
          builder: (context, ref, _) {
            final asyncValue = ref.watch(categoryControllerProvider);
            return asyncValue.when(
              data: (categoryList) => AnimationLimiter(
                child: RefreshIndicator(
                  onRefresh: () async {
                    ref.refresh(categoryControllerProvider).value;
                  },
                  child: GridView.builder(
                    padding:
                        EdgeInsets.symmetric(horizontal: 16.w, vertical: 20.h),
                    gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                      mainAxisSpacing: 15.h,
                      crossAxisSpacing: 0.w,
                      childAspectRatio: 90.w / 105.w,
                      crossAxisCount: columnCount,
                    ),
                    itemCount: categoryList.length,
                    itemBuilder: (BuildContext context, int index) {
                      return AnimationConfiguration.staggeredGrid(
                        position: index,
                        duration: const Duration(milliseconds: 375),
                        columnCount: columnCount,
                        child: ScaleAnimation(
                          child: FadeInAnimation(
                            child: CategoryCard(
                                category: categoryList[index],
                                // TODO need to work here
                                onTap: () {
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(
                                      builder: (_) => ShopListScreen(
                                          categoryId: categoryList[index].id,
                                          zoneName:
                                              categoryList[index].name ?? '',
                                          zoneImage:
                                              categoryList[index].thumbnail ??
                                                  ''),
                                    ),
                                  );
                                  // if (categoryList[index]
                                  //     .subCategories
                                  //     .isNotEmpty) {
                                  //   showModalBottomSheet(
                                  //     context: context,
                                  //     builder: (context) =>
                                  //         SubCategoriesBottomSheet(
                                  //       category: categoryList[index],
                                  //     ),
                                  //   );
                                  // } else {
                                  //   GlobalFunction
                                  //       .navigatorKey.currentContext!.nav
                                  //       .pushNamed(
                                  //     Routes.getProductsViewRouteName(
                                  //       AppConstants.appServiceName,
                                  //     ),
                                  //     arguments: [
                                  //       categoryList[index].id,
                                  //       categoryList[index].name,
                                  //       null,
                                  //       null,
                                  //       null,
                                  //       categoryList[index].subCategories,
                                  //     ],
                                  //   );
                                  // }
                                }),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ),
              error: (error, stackTrace) => Center(
                child: Text(
                  error.toString(),
                ),
              ),
              loading: () => const Center(
                child: CircularProgressIndicator(),
              ),
            );
          },
        ),
      ),
    );
  }
}
