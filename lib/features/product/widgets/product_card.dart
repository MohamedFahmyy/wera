// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_notifers_provider.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class ProductCard extends ConsumerStatefulWidget {
  final Product product;
  final void Function()? onTapEdit;

  const ProductCard({
    super.key,
    required this.product,
    required this.onTapEdit,
  });

  @override
  ConsumerState<ProductCard> createState() => _ProductCardState();
}

class _ProductCardState extends ConsumerState<ProductCard> {
  bool? isActive;
  @override
  void initState() {
    isActive = widget.product.isActive;
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        GestureDetector(
          onTap: () {
            ref
                .read(getProductDetailsNotifierProvider.notifier)
                .getProductDetails(productId: widget.product.id);
            GoRouter.of(GlobalFunction.context).push(
              Routes.productDetailsScreen,
              extra: {'productId': widget.product.id},
            );
          },
          child: Container(
            padding: EdgeInsets.symmetric(horizontal: 8.w, vertical: 8.h),
            decoration: BoxDecoration(
              color: colors(context).containerColor,
              borderRadius: BorderRadius.circular(8.r),
            ),
            child: Row(
              children: [
                SizedBox(
                  height: 48.h,
                  width: 48.h,
                  child: CachedNetworkImage(
                    imageUrl: widget.product.thumbnail!,
                    fit: BoxFit.cover,
                  ),
                ),
                Gap(8.w),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: MediaQuery.of(context).size.width * 0.5,
                      child: Text(
                        widget.product.name ?? '',
                        overflow: TextOverflow.ellipsis,
                        style: AppTextStyle(
                          context: context,
                        ).text12B700.copyWith(fontWeight: FontWeight.w600),
                      ),
                    ),
                    Gap(4.h),
                    RichText(
                      text: TextSpan(
                        children: [
                          TextSpan(
                            text: 'Price',
                            style: AppTextStyle(
                              context: context,
                            ).text12B700.copyWith(
                              fontSize: 10.sp,
                              fontWeight: FontWeight.w400,
                              color: AppStaticColor.gray,
                            ),
                          ),
                          TextSpan(
                            text: ' \$${widget.product.price}',
                            style: AppTextStyle(
                              context: context,
                            ).text12B700.copyWith(
                              fontSize: 10.sp,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Gap(4.h),
                    RichText(
                      text: TextSpan(
                        children: [
                          TextSpan(
                            text: 'Discount Price',
                            style: AppTextStyle(
                              context: context,
                            ).text12B700.copyWith(
                              fontSize: 10.sp,
                              fontWeight: FontWeight.w400,
                              color: AppStaticColor.gray,
                            ),
                          ),
                          TextSpan(
                            text: ' \$${widget.product.discountPrice ?? 0}',
                            style: AppTextStyle(
                              context: context,
                            ).text12B700.copyWith(
                              fontSize: 10.sp,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Spacer(),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    SvgPicture.asset(Assets.svg.infoEdit),
                    Gap(4.h),
                    Transform.scale(
                      scale: 0.7,
                      origin: const Offset(40, 10),
                      child: Switch(
                        trackOutlineColor: WidgetStateProperty.all(
                          Colors.transparent,
                        ),
                        inactiveTrackColor: AppStaticColor.gray.withOpacity(
                          0.3,
                        ),
                        value: isActive ?? widget.product.isActive,
                        onChanged: (value) {
                          ref
                              .read(
                                toggleProductStatusNotifierProvider.notifier,
                              )
                              .toggleProductStatus(productId: widget.product.id)
                              .then((value) {
                                setState(() {
                                  if (value[0]) {
                                    if (isActive != null) {
                                      isActive = !isActive!;
                                    }
                                  }
                                });
                              });
                        },
                        materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
        Positioned(
          right: -30,
          top: -32,
          left: null,
          child: GestureDetector(
            onTap: widget.onTapEdit,
            child: _buildCorner(),
          ),
        ),
      ],
    );
  }

  Widget _buildCorner() {
    return Container(
      width: 70.w,
      height: 70.h,
      decoration: BoxDecoration(
        border: Border.all(
          color: colors(ContextLess.context).accentColor!,
          width: 2,
        ),
        borderRadius: BorderRadius.circular(100),
      ),
    );
  }
}
