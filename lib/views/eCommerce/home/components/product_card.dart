import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:hive/hive.dart';
import 'package:ready_ecommerce/config/app_color.dart';
import 'package:ready_ecommerce/config/app_constants.dart';
import 'package:ready_ecommerce/config/app_text_style.dart';
import 'package:ready_ecommerce/config/theme.dart';
import 'package:ready_ecommerce/routes.dart';
import 'package:ready_ecommerce/services/common/hive_service_provider.dart';
import 'package:ready_ecommerce/utils/context_less_navigation.dart';
import 'package:ready_ecommerce/utils/global_function.dart';

import '../../../../components/ecommerce/add_to_cart_bottom_sheet.dart';
import '../../../../components/ecommerce/confirmation_dialog.dart';
import '../../../../components/ecommerce/increment_button.dart';
import '../../../../controllers/eCommerce/product/product_controller.dart';
import '../../../../controllers/misc/misc_controller.dart';
import '../../../../models/eCommerce/product/product.dart';

class ProductCard extends ConsumerStatefulWidget {
  final Product product;
  final void Function()? onTap;

  const ProductCard({
    super.key,
    required this.product,
    required this.onTap,
  });

  @override
  ConsumerState<ProductCard> createState() => _ProductCardState();
}

class _ProductCardState extends ConsumerState<ProductCard> {
  bool isFavorite = false;

  @override
  void initState() {
    super.initState();
    final notifier = ref.read(productControllerProvider.notifier);
    isFavorite =
        notifier.favoriteProducts.any((p) => p.id == widget.product.id);
  }

  @override
  Widget build(BuildContext context) {
    final notifier = ref.read(productControllerProvider.notifier);

    return Material(
      color: Theme.of(context).scaffoldBackgroundColor,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(8.0.r),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(8.0.r),
        onTap: widget.onTap,
        child: Container(
          padding: EdgeInsets.symmetric(horizontal: 5.w, vertical: 5.h),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(8.0.r),
            color: Theme.of(context).scaffoldBackgroundColor,
            boxShadow: [
              BoxShadow(
                color: colors(context).accentColor!,
                offset: const Offset(0, 2),
                blurRadius: 10,
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildProductImage(context, notifier),
              _buildProductInformation(context),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildProductImage(BuildContext context, ProductController notifier) {
    final box = Hive.box(AppConstants.appSettingsBox);
    final appLocal = box.get(AppConstants.appLocal);
    return Stack(
      children: [
        SizedBox(
          height: 120.h,
          width: double.infinity,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(5.r),
            child: CachedNetworkImage(
              imageUrl: widget.product.thumbnail,
              fit: BoxFit.cover,
            ),
          ),
        ),
        if (widget.product.discountPercentage != 0)
          _buildDiscountBadge(context),
        if (widget.product.quantity == 0)
          Positioned.fill(
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(5.r),
                color: Colors.black.withOpacity(0.6),
              ),
              child: Center(
                child: Text(
                  'Out of Stock',
                  style: AppTextStyle(context).subTitle.copyWith(
                        color: colors(context).light,
                      ),
                ),
              ),
            ),
          ),

        // ❤️ Favorite button
        Positioned(
          top: 4.h,
          right: appLocal == 'ar' ? null : -4.w,
          left: appLocal == 'ar' ? 6.w : null,
          child: Padding(
            padding: const EdgeInsets.only(top: 0.0, right: 8.0),
            child: Container(
              height: 24.h,
              width: 24.w,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: Colors.black12,
                    offset: Offset(0, 2),
                    blurRadius: 8,
                    spreadRadius: 0,
                  ),
                ],
              ),
              child: GestureDetector(
                onTap: () {
                  if (ref.read(hiveServiceProvider).userIsLoggedIn()) {
                    setState(() {
                      isFavorite = !isFavorite;
                    });
                    notifier.favoriteProductAddRemove(
                      productId: widget.product.id,
                    );
                  } else {
                    showDialog(
                      context: context,
                      builder: (_) => ConfirmationDialog(
                        title:
                            'You are unable to favorite products without login!',
                        confirmButtonText: 'Login',
                        onPressed: () {
                          context.nav.pushNamedAndRemoveUntil(
                            Routes.login,
                            (route) => false,
                          );
                        },
                      ),
                    );
                  }
                },
                child: Icon(
                  isFavorite ? Icons.favorite : Icons.favorite_border,
                  color: isFavorite ? Colors.red : Colors.grey,
                  size: 16.sp, // container এর সাথে fit করে থাকবে
                ),
              ),
            ),
          ),
        )
      ],
    );
  }

  Widget _buildDiscountBadge(BuildContext context) {
    return Positioned(
      top: 0,
      child: Container(
        padding: EdgeInsets.symmetric(horizontal: 2.w, vertical: 1.h),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(5.r),
          color: EcommerceAppColor.red,
        ),
        child: Text(
          '-${widget.product.discountPercentage}%',
          style: AppTextStyle(context).bodyTextSmall.copyWith(
                color: colors(context).light,
                fontWeight: FontWeight.w700,
              ),
        ),
      ),
    );
  }

  // Widget _buildProductInformation(BuildContext context) {
  //   return Column(
  //     crossAxisAlignment: CrossAxisAlignment.start,
  //     children: [
  //       Gap(5.h),
  //       Text(
  //         '${widget.product.name}\n',
  //         style: AppTextStyle(context)
  //             .bodyText
  //             .copyWith(fontWeight: FontWeight.w500),
  //         maxLines: 2,
  //         overflow: TextOverflow.ellipsis,
  //       ),
  //     ],
  //   );
  // }

  Widget _buildProductInformation(BuildContext context) {
    final product = widget.product;

    return Flexible(
      flex: 5,
      fit: FlexFit.tight,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Gap(5.h),

          // ✅ Product name
          Text(
            "${product.name}\n",
            style: AppTextStyle(context)
                .bodyText
                .copyWith(fontWeight: FontWeight.w500),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),

          Gap(10.h),

          // ✅ Rating + Reviews + Sold
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Icon(
                    Icons.star_rounded,
                    size: 16.sp,
                    color: EcommerceAppColor.carrotOrange,
                  ),
                  Text(
                    product.rating.toString(),
                    style: AppTextStyle(context)
                        .bodyTextSmall
                        .copyWith(fontWeight: FontWeight.w700, fontSize: 12.sp),
                  ),
                  Gap(5.w),
                  Text(
                    '(${product.totalReviews})',
                    style: AppTextStyle(context)
                        .bodyTextSmall
                        .copyWith(fontSize: 12.sp, fontWeight: FontWeight.w500),
                  ),
                ],
              ),
              CircleAvatar(
                radius: 2.5,
                backgroundColor: EcommerceAppColor.lightGray.withOpacity(0.3),
              ),
              Text(
                '${product.totalSold} Sold',
                style: AppTextStyle(context)
                    .bodyTextSmall
                    .copyWith(fontWeight: FontWeight.w500, fontSize: 12.sp),
              ),
            ],
          ),

          const Spacer(),

          // ✅ Price + Add to Cart Button
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Column(
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  if (product.discountPrice > 0) ...[
                    Text(
                      GlobalFunction.price(
                        ref: ref,
                        price: product.discountPrice.toString(),
                      ),
                      style: AppTextStyle(context)
                          .bodyText
                          .copyWith(fontWeight: FontWeight.bold),
                    ),
                  ] else ...[
                    Text(
                      GlobalFunction.price(
                        ref: ref,
                        price: product.price.toString(),
                      ),
                      style: AppTextStyle(context)
                          .bodyText
                          .copyWith(fontWeight: FontWeight.bold),
                    ),
                  ],

                  // Show Original Price (cut-through) if discount exists
                  Visibility(
                    visible: product.discountPrice > 0,
                    child: Text(
                      GlobalFunction.price(
                        ref: ref,
                        price: product.price.toString(),
                      ),
                      style: AppTextStyle(context).bodyText.copyWith(
                            color: EcommerceAppColor.lightGray,
                            decoration: TextDecoration.lineThrough,
                            decorationColor: EcommerceAppColor.lightGray,
                            fontSize: 12.sp,
                          ),
                    ),
                  ),
                ],
              ),

              // ✅ Increment / Add to Cart button
              IncrementButton(
                onTap: () {
                  ref.refresh(selectedProductColorIndex.notifier).state;
                  ref.refresh(selectedProductSizeIndex.notifier).state;
                  showModalBottomSheet(
                    isScrollControlled: true,
                    isDismissible: false,
                    barrierColor: colors(context).accentColor!.withOpacity(0.8),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16.r),
                    ),
                    context: context,
                    builder: (_) => AddToCartBottomSheet(
                      product: product,
                    ),
                  );
                },
              ),
            ],
          ),

          Gap(product.discountPrice > 0 ? 10.h : 12),
        ],
      ),
    );
  }
}
