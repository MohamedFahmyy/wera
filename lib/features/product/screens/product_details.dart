import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_notifers_provider.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';

class ProductDetailsScreen extends ConsumerWidget {
  final int productId;
  const ProductDetailsScreen(this.productId, {super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title:  Text(S.of(context).productDetails),
        actions: [
          TextButton.icon(
            onPressed: () {
              if (ref.read(getProductDetailsNotifierProvider) is AsyncData) {
                final productMetaData =
                    ref.read(productMetaDataNotifierProvider).value;
                final productDetails =
                    ref.read(getProductDetailsNotifierProvider).value;
                GoRouter.of(context).pushNamed(
                  Routes.addProductScreen,
                  extra: {
                    'metaData': productMetaData,
                    'productDetails': productDetails,
                  },
                );
              }
            },
            label: Text(
              S.of(context).edit,
              style: AppTextStyle(context: context).text14B400,
            ),
            icon: SvgPicture.asset(Assets.svg.edit),
          ),
        ],
      ),
      body: ref
          .watch(getProductDetailsNotifierProvider)
          .when(
            data:
                (details) => SingleChildScrollView(
                  child: Column(
                    children: [
                      _buildShortDesWidget(context, details),
                      _buildGeneralInfoWidget(context, details),
                      _buildPriceInfoWidget(context, details),
                      _buildDescInfoWidget(context, details),
                      _buildThumbnailWidget(context, details),
                      _buildAdditionalThumbnailWidget(context, details),
                    ],
                  ),
                ),
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (error, stackTrace) => Center(child: Text(error.toString())),
          ),
    );
  }

  Widget _buildShortDesWidget(BuildContext context, ProductDetails details) {
    return Container(
      width: double.infinity,
      margin: EdgeInsets.only(top: 8.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            details.name,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Text(
            S.of(context).shortDescription,
            style: AppTextStyle(
              context: context,
            ).text14B700.copyWith(fontWeight: FontWeight.w500),
          ),
          Gap(8.h),
          Text(
            details.shortDescription,
            style: AppTextStyle(context: context).text12B700.copyWith(
              fontWeight: FontWeight.w400,
              color: colors(context).hintTextColor,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildGeneralInfoWidget(BuildContext context, ProductDetails details) {
    return Container(
      margin: EdgeInsets.only(top: 8.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(context).generalInformation,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(thickness: 2, color: AppStaticColor.gray.withOpacity(0.3)),
          Gap(16.h),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).brand,
            value: details.brand != null ? details.brand!.name : 'No Brand',
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).categories,
            value: details.category.name,
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).subCategory,
            value: details.subCategory.map((e) => e.name).join(', '),
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).color,
            value: details.color.map((e) => e.name).join(', '),
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).unit,
            value: details.unit?.name ?? '',
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).size,
            value: details.size.map((e) => e.name).join(', '),
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).productSKU,
            value: details.code.toString(),
          ),
        ],
      ),
    );
  }

  Widget _buildPriceInfoWidget(BuildContext context, ProductDetails details) {
    return Container(
      margin: EdgeInsets.only(top: 8.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(context).priceInformation,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(thickness: 2, color: AppStaticColor.gray.withOpacity(0.3)),
          Gap(16.h),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).price,
            value: '\$${details.price}',
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).discountPrice,
            value: '\$${details.discountPrice}',
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).currentStockQuantity,
            value: details.quantity.toString(),
          ),
          _buildInfoRowWidget(
            context: context,
            key: S.of(context).minimumOrderQuantity,
            value: details.minOrderQuantity.toString(),
          ),
        ],
      ),
    );
  }

  Widget _buildDescInfoWidget(BuildContext context, ProductDetails details) {
    return Container(
      margin: EdgeInsets.only(top: 8.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(context).description,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(thickness: 2, color: AppStaticColor.gray.withOpacity(0.3)),
          Gap(16.h),
          Html(data: details.description),
          // Text(
          //   "The iPhone 15 Pro 128GB Global Version offers cutting-edge technology in a sleek design. With its powerful performance, stunning camera capabilities, and expansive storage, it's perfect for users seeking premium features on a global scale.The iPhone 15 Pro 128GB Global Version offers cutting-edge technology in a sleek design. With its powerful performance, stunning camera capabilities, and expansive storage, it's perfect for users seeking premium features on a global scale.The iPhone 15 Pro 128GB Global Version offers cutting-edge technology in a sleek design. With its powerful performance, stunning camera capabilities, and expansive storage, it's perfect for users seeking premium features on a global scale.",
          //   style: AppTextStyle(context: context)
          //       .text14B400
          //       .copyWith(color: AppStaticColor.gray, fontSize: 12.sp),
          // )
        ],
      ),
    );
  }

  Widget _buildThumbnailWidget(BuildContext context, ProductDetails details) {
    return Container(
      margin: EdgeInsets.only(top: 8.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(context).thumbnail,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(thickness: 2, color: AppStaticColor.gray.withOpacity(0.3)),
          _buildThumbnailImageWidget(
            context,
            details.thumbnail,
            Size(156.w, 156.h),
          ),
        ],
      ),
    );
  }

  Widget _buildAdditionalThumbnailWidget(
    BuildContext context,
    ProductDetails details,
  ) {
    return Container(
      margin: EdgeInsets.only(top: 8.h, bottom: 40.h),
      color: colors(context).containerColor,
      padding: EdgeInsets.all(16.dm),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(context).additionalThumbnails,
            style: AppTextStyle(
              context: context,
            ).text16B700.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(thickness: 2, color: AppStaticColor.gray.withOpacity(0.3)),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: List.generate(
                details.additionalThumbnails.length,
                (index) => _buildThumbnailImageWidget(
                  context,
                  details.additionalThumbnails[index].thumbnail,
                  Size(90.w, 90.h),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoRowWidget({
    required BuildContext context,
    required String key,
    required String value,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: 8.h),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            key,
            style: AppTextStyle(
              context: context,
            ).text14B400.copyWith(color: AppStaticColor.gray),
          ),
          Text(
            value,
            style: AppTextStyle(
              context: context,
            ).text14B700.copyWith(fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }

  Widget _buildThumbnailImageWidget(
    BuildContext context,
    String path, [
    Size size = const Size(90, 90),
  ]) {
    return Container(
      margin: EdgeInsets.only(right: 16.w, top: 16.h, bottom: 16.h),
      height: size.height.h,
      width: size.width.w,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12.r),
        border: Border.all(
          color: colors(context).hintTextColor!.withOpacity(0.3),
        ),
        image: DecorationImage(
          image: CachedNetworkImageProvider(path),
          fit: BoxFit.fill,
        ),
      ),
    );
  }
}
