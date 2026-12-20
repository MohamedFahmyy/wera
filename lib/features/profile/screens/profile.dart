import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/features/profile/models/profile_details.dart';
import 'package:razin_commerce_seller_flutter/features/profile/providers/profile_provider.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class Profile extends StatelessWidget {
  const Profile({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: _buildAppBar(),
      backgroundColor: colors(context).containerColor,
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    return Consumer(
      builder: (context, ref, _) {
        return ref
            .watch(profileDetailsServiceProvider)
            .when(
              data:
                  (profileDetails) => SingleChildScrollView(
                    child: Column(
                      children: [
                        _buildThemeSwitch(),
                        _buildUserInfoCard(profileDetails: profileDetails),
                        _buildShopInfoCard(profileDetails: profileDetails),
                        _buildProductsWidget(profileDetails: profileDetails),
                        _buildShopSettingsCard(profileDetails: profileDetails),
                        _shopBannersCardWidget(profileDetails: profileDetails),
                      ],
                    ),
                  ),
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (error, stackTrace) => Text(error.toString()),
            );
      },
    );
  }

  _buildThemeSwitch() {
    return Consumer(
      builder:
          (context, ref, _) => Padding(
            padding: EdgeInsets.symmetric(horizontal: 20.w).copyWith(top: 10.h),
            child: Row(
              children: [
                _buildThemeWidget(context, ref),
                const Spacer(),
                _buildLocaleWidget(context, ref),
              ],
            ),
          ),
    );
  }

  SizedBox _buildThemeWidget(BuildContext context, WidgetRef ref) {
    return SizedBox(
      child: Row(
        children: [
          Text(
            S.of(context).themeMode,
            style: AppTextStyle(context: context).text16B400,
          ),
          Gap(8.w),
          ValueListenableBuilder(
            valueListenable: Hive.box(AppConstants.appSettingsBox).listenable(),
            builder: (context, box, _) {
              final isDark =
                  box.get(AppConstants.isDarkTheme, defaultValue: false) ??
                  false;
              return Switch(
                value: isDark,
                onChanged: (value) {
                  ref.read(hiveServiceProvider).setAppTheme(isDarkTheme: value);
                },
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildLocaleWidget(BuildContext context, WidgetRef ref) {
    return Container(
      padding: EdgeInsets.all(3.r),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8.r),
        border: Border.all(color: colors(context).accentColor!),
      ),
      child: ValueListenableBuilder(
        valueListenable: Hive.box(AppConstants.appSettingsBox).listenable(),
        builder: (context, box, _) {
          final String appLocale = box.get(
            AppConstants.appLocal,
            defaultValue: 'ar',
          );
          return DropdownButton(
            padding: EdgeInsets.zero,
            isDense: true,
            // elevation: 0,
            underline: const SizedBox(),
            style: AppTextStyle(context: context).text14B400,
            value: appLocale,
            items:
                appLocales
                    .map(
                      (locale) => DropdownMenuItem(
                        value: locale['value'],
                        child: Text(locale['key'] ?? ''),
                      ),
                    )
                    .toList(),
            onChanged: (value) {
              if (value == null) return;
              ref.read(hiveServiceProvider).setAppLocale(appLocale: value);
            },
          );
        },
      ),
    );
  }

  _buildAppBar() {
    return PreferredSize(
      preferredSize: Size(double.infinity, 190.h),
      child: Consumer(
        builder: (context, ref, _) {
          return ref
              .watch(profileDetailsServiceProvider)
              .maybeWhen(
                orElse: () => const SizedBox(),
                data:
                    (profileDetails) => Stack(
                      children: [
                        Container(
                          width: double.infinity,
                          padding: EdgeInsets.symmetric(
                            horizontal: 16.w,
                            vertical: 12.h,
                          ),
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: const Alignment(-0.99, -0.12),
                              end: const Alignment(0.99, 0.12),
                              colors: [
                                AppStaticColor.black,
                                colors(context).primaryColor!,
                              ],
                            ),
                          ),
                          child: Stack(
                            children: [
                              Container(
                                padding: EdgeInsets.symmetric(
                                  horizontal: 16.w,
                                  vertical: 12.h,
                                ),
                                decoration: BoxDecoration(
                                  color:
                                      colors(
                                        ContextLess.context,
                                      ).containerColor,
                                  borderRadius: BorderRadius.circular(16.r),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Stack(
                                      clipBehavior: Clip.none,
                                      children: [
                                        Container(
                                          height: 64.h,
                                          width: 64.h,
                                          decoration: BoxDecoration(
                                            borderRadius: BorderRadius.circular(
                                              16.dm,
                                            ),
                                            color:
                                                colors(
                                                  GlobalFunction.context,
                                                ).dark,
                                          ),
                                          child: ClipRRect(
                                            borderRadius: BorderRadius.circular(
                                              16.dm,
                                            ),
                                            child: CachedNetworkImage(
                                              imageUrl:
                                                  profileDetails.shop.logo,
                                              fit: BoxFit.cover,
                                            ),
                                          ),
                                        ),
                                        Positioned(
                                          bottom: -5,
                                          right: -5,
                                          child: CircleAvatar(
                                            radius: 18.r,
                                            backgroundColor:
                                                colors(
                                                  GlobalFunction.context,
                                                ).light,
                                            child: CircleAvatar(
                                              backgroundColor:
                                                  colors(
                                                    GlobalFunction.context,
                                                  ).primaryColor,
                                              backgroundImage:
                                                  CachedNetworkImageProvider(
                                                    profileDetails.profilePhoto,
                                                  ),
                                              radius: 16.sp,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    Gap(8.h),
                                    Text(
                                      profileDetails.shop.name,
                                      style:
                                          AppTextStyle(
                                            context: context,
                                          ).text16B700,
                                    ),
                                    Row(
                                      children: [
                                        Row(
                                          children: [
                                            const Icon(
                                              Icons.star_rounded,
                                              color: AppStaticColor.orange,
                                            ),
                                            Gap(5.w),
                                            Text(
                                              profileDetails.shop.rating
                                                  .toString(),
                                              style:
                                                  AppTextStyle(
                                                    context: context,
                                                  ).text12B700,
                                            ),
                                            Gap(5.w),
                                            Text(
                                              '(${profileDetails.shop.totalReviews})',
                                              style: AppTextStyle(
                                                context: context,
                                              ).text12B700.copyWith(
                                                fontWeight: FontWeight.w400,
                                                color: AppStaticColor.gray,
                                              ),
                                            ),
                                          ],
                                        ),
                                        Gap(16.w),
                                        Container(
                                          height: 12.h,
                                          width: 1.w,
                                          color: AppStaticColor.gray,
                                        ),
                                        Gap(16.w),
                                        Text(
                                          '${profileDetails.shop.totalProducts}+ ${S.of(context).products}',
                                          style: AppTextStyle(
                                            context: context,
                                          ).text12B700.copyWith(
                                            fontWeight: FontWeight.w400,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              Positioned(
                                top: 16.h,
                                right:
                                    GlobalFunction.appLocale(ref: ref) == 'ar'
                                        ? 240.w
                                        : 16.w,
                                left:
                                    GlobalFunction.appLocale(ref: ref) == 'ar'
                                        ? 16.w
                                        : 240.w,
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    // OnlineSwitch(
                                    //   isOnline: profileDetails.shop.shopStatus !=
                                    //       'Offline',
                                    // ),
                                    Gap(30.h),
                                    GestureDetector(
                                      onTap: () {
                                        showDialog(
                                          context: context,
                                          builder:
                                              (context) => AlertDialog(
                                                title: Text(
                                                  S.of(context).logout,
                                                  style: AppTextStyle(
                                                    context: context,
                                                  ).text16B700.copyWith(
                                                    color: AppStaticColor.black,
                                                    fontSize: 18.sp,
                                                  ),
                                                ),
                                                content: Text(
                                                  S
                                                      .of(context)
                                                      .areYouSureWantToLogout,
                                                ),
                                                actions: [
                                                  TextButton(
                                                    onPressed: () {
                                                      Navigator.pop(context);
                                                    },
                                                    child: Text(
                                                      S.of(context).cancel,
                                                    ),
                                                  ),
                                                  TextButton(
                                                    onPressed: () {
                                                      ref
                                                          .read(
                                                            hiveServiceProvider,
                                                          )
                                                          .clearToken();
                                                      GoRouter.of(
                                                        context,
                                                      ).go(Routes.login);
                                                    },
                                                    child: Text(
                                                      S.of(context).confirm,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                        );
                                      },
                                      child: SvgPicture.asset(
                                        Assets.svg.logout,
                                        height: 30.h,
                                        width: 20.w,
                                        colorFilter: ColorFilter.mode(
                                          AppStaticColor.primary,
                                          BlendMode.srcIn,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
              );
        },
      ),
    );
  }

  Widget _buildUserInfoCard({required UserAccountDetails profileDetails}) {
    return Consumer(
      builder: (context, ref, _) {
        return Padding(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          child: Stack(
            clipBehavior: Clip.hardEdge,
            children: [
              Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 8.h),
                decoration: BoxDecoration(
                  border: Border.all(
                    color: colors(ContextLess.context).accentColor!,
                    width: 2,
                  ),
                  borderRadius: BorderRadius.circular(16.r),
                ),
                child: Column(
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            SvgPicture.asset(
                              Assets.svg.activeProfile,
                              colorFilter: ColorFilter.mode(
                                AppStaticColor.primary,
                                BlendMode.srcIn,
                              ),
                            ),
                            Gap(4.w),
                            Text(
                              S.of(context).userInfo,
                              style:
                                  AppTextStyle(
                                    context: ContextLess.context,
                                  ).text14B700,
                            ),
                          ],
                        ),
                        _buildEditButton(),
                      ],
                    ),
                    Gap(12.h),
                    Row(
                      children: [
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).fullName,
                            value:
                                '${profileDetails.firstName} ${profileDetails.lastName ?? ''}',
                          ),
                        ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).phoneNumber,
                            value: profileDetails.phone,
                          ),
                        ),
                      ],
                    ),
                    Gap(16.h),
                    Row(
                      children: [
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).gender,
                            value: profileDetails.gender,
                          ),
                        ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).email,
                            value: profileDetails.email,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              Positioned(
                right: GlobalFunction.appLocale(ref: ref) == 'ar' ? null : -45,
                top: -55,
                left: GlobalFunction.appLocale(ref: ref) == 'ar' ? -45 : null,
                child: GestureDetector(
                  onTap: () {
                    GoRouter.of(
                      GlobalFunction.context,
                    ).push(Routes.userInfo, extra: profileDetails);
                  },
                  child: _buildCorner(),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildShopInfoCard({required UserAccountDetails profileDetails}) {
    return Consumer(
      builder: (context, ref, _) {
        return Padding(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          child: Stack(
            clipBehavior: Clip.hardEdge,
            children: [
              Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 8.h),
                decoration: BoxDecoration(
                  border: Border.all(
                    color: colors(ContextLess.context).accentColor!,
                    width: 2,
                  ),
                  borderRadius: BorderRadius.circular(16.r),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            SvgPicture.asset(
                              width: 24.w,
                              Assets.svg.shop,
                              colorFilter: ColorFilter.mode(
                                AppStaticColor.primary,
                                BlendMode.srcIn,
                              ),
                            ),
                            Gap(4.w),
                            Text(
                              S.of(context).shopInfo,
                              style:
                                  AppTextStyle(
                                    context: ContextLess.context,
                                  ).text14B700,
                            ),
                          ],
                        ),
                        _buildEditButton(),
                      ],
                    ),
                    Gap(12.h),
                    Row(
                      children: [
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).shopName,
                            value: profileDetails.shop.name,
                          ),
                        ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).shopPhoneNumber,
                            value: profileDetails.phone,
                          ),
                        ),
                      ],
                    ),
                    Gap(16.h),
                    _buildInfoColumn(
                      key: S.of(context).address,
                      value: profileDetails.shop.address ?? '',
                    ),
                    Gap(16.h),
                    _buildDescriptionWidget(
                      description: profileDetails.shop.description ?? '',
                    ),
                  ],
                ),
              ),
              Positioned(
                right: GlobalFunction.appLocale(ref: ref) == 'ar' ? null : -45,
                top: -55,
                left: GlobalFunction.appLocale(ref: ref) == 'ar' ? -45 : null,
                child: GestureDetector(
                  onTap: () {
                    GoRouter.of(
                      GlobalFunction.context,
                    ).push(Routes.shopInfo, extra: profileDetails);
                  },
                  child: _buildCorner(),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildProductsWidget({required UserAccountDetails profileDetails}) {
    return GestureDetector(
      onTap:
          () => GoRouter.of(GlobalFunction.context).push(Routes.productsScreen),
      child: Container(
        margin: EdgeInsets.symmetric(horizontal: 16.w),
        width: double.infinity,
        padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 12.h),
        decoration: BoxDecoration(
          border: Border.all(
            color: colors(ContextLess.context).accentColor!,
            width: 2,
          ),
          borderRadius: BorderRadius.circular(16.r),
        ),
        child: Row(
          children: [
            SvgPicture.asset(Assets.svg.box, width: 24.w),
            Gap(3.w),
            Text(
              S.of(ContextLess.context).products,
              style: AppTextStyle(context: ContextLess.context).text14B700,
            ),
            Gap(4.w),
            Text(
              '( ${profileDetails.shop.totalProducts} ${S.of(ContextLess.context).items} )',
              style: AppTextStyle(
                context: ContextLess.context,
              ).text12B700.copyWith(
                color: colors(ContextLess.context).textColor?.withOpacity(0.4),
              ),
            ),
            const Spacer(),
            SvgPicture.asset(Assets.svg.arrowRight),
          ],
        ),
      ),
    );
  }

  Widget _buildShopSettingsCard({required UserAccountDetails profileDetails}) {
    return Consumer(
      builder: (context, ref, _) {
        return Padding(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          child: Stack(
            clipBehavior: Clip.hardEdge,
            children: [
              Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 8.h),
                decoration: BoxDecoration(
                  border: Border.all(
                    color: colors(ContextLess.context).accentColor!,
                    width: 2,
                  ),
                  borderRadius: BorderRadius.circular(16.r),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            SvgPicture.asset(
                              width: 24.w,
                              Assets.svg.shopSettings,
                              colorFilter: ColorFilter.mode(
                                AppStaticColor.primary,
                                BlendMode.srcIn,
                              ),
                            ),
                            Gap(4.w),
                            Text(
                              S.of(context).shopSettings,
                              style:
                                  AppTextStyle(
                                    context: ContextLess.context,
                                  ).text14B700,
                            ),
                          ],
                        ),
                        _buildEditButton(),
                      ],
                    ),
                    Gap(12.h),
                    Row(
                      children: [
                        // Flexible(
                        //   fit: FlexFit.tight,
                        //   flex: 1,
                        //   child: _buildInfoColumn(
                        //     key: S.of(context).deliveryCharge,
                        //     value: '\$30',
                        //   ),
                        // ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).EstimatedDeliveryTime,
                            value:
                                '${profileDetails.shop.estimatedDeliveryTime} ${S.of(context).days}',
                          ),
                        ),
                      ],
                    ),
                    Gap(16.h),
                    Row(
                      children: [
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).openingTime,
                            value: '${profileDetails.shop.openTime} AM',
                          ),
                        ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).closingTime,
                            value: '${profileDetails.shop.closeTime} PM',
                          ),
                        ),
                      ],
                    ),
                    Gap(16.h),
                    Row(
                      children: [
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).offDays,
                            value: profileDetails.shop.offDay.join(', '),
                          ),
                        ),
                        Flexible(
                          fit: FlexFit.tight,
                          flex: 1,
                          child: _buildInfoColumn(
                            key: S.of(context).orderIdPrefix,
                            value: profileDetails.shop.prefix,
                          ),
                        ),
                      ],
                    ),
                    Gap(16.h),
                    _buildInfoColumn(
                      key: S.of(context).minOrderAmount,
                      value: '\$${profileDetails.shop.minOrderAmount}',
                    ),
                  ],
                ),
              ),
              Positioned(
                right: GlobalFunction.appLocale(ref: ref) == 'ar' ? null : -45,
                top: -55,
                left: GlobalFunction.appLocale(ref: ref) == 'ar' ? -45 : null,
                child: GestureDetector(
                  onTap: () {
                    GoRouter.of(
                      GlobalFunction.context,
                    ).push(Routes.shopSettings, extra: profileDetails);
                  },
                  child: _buildCorner(),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _shopBannersCardWidget({required UserAccountDetails profileDetails}) {
    return Consumer(
      builder: (context, ref, _) {
        return Padding(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          child: Stack(
            clipBehavior: Clip.hardEdge,
            children: [
              Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 8.h),
                decoration: BoxDecoration(
                  border: Border.all(
                    color: colors(ContextLess.context).accentColor!,
                    width: 2,
                  ),
                  borderRadius: BorderRadius.circular(16.r),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            SvgPicture.asset(
                              width: 24.w,
                              Assets.svg.shopGallery,
                              colorFilter: ColorFilter.mode(
                                AppStaticColor.primary,
                                BlendMode.srcIn,
                              ),
                            ),
                            Gap(4.w),
                            Text(
                              S.of(context).shopBanners,
                              style:
                                  AppTextStyle(
                                    context: ContextLess.context,
                                  ).text14B700,
                            ),
                          ],
                        ),
                        _buildEditButton(),
                      ],
                    ),
                    Gap(12.h),
                    _buildBannerListWidget(profileDetails: profileDetails),
                  ],
                ),
              ),
              Positioned(
                right: GlobalFunction.appLocale(ref: ref) == 'ar' ? null : -45,
                top: -55,
                left: GlobalFunction.appLocale(ref: ref) == 'ar' ? -45 : null,
                child: GestureDetector(
                  onTap: () {
                    GoRouter.of(
                      GlobalFunction.context,
                    ).push(Routes.shopBanners, extra: profileDetails);
                  },
                  child: _buildCorner(),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildCorner() {
    return Container(
      width: 100.w,
      height: 100.h,
      decoration: BoxDecoration(
        border: Border.all(
          color: colors(ContextLess.context).accentColor!,
          width: 2,
        ),
        borderRadius: BorderRadius.circular(100),
      ),
    );
  }

  Widget _buildEditButton() {
    return SvgPicture.asset(
      Assets.svg.infoEdit,
      colorFilter: ColorFilter.mode(AppStaticColor.primary, BlendMode.srcIn),
    );
  }

  Widget _buildInfoColumn({required String key, required String value}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          key,
          style: AppTextStyle(
            context: ContextLess.context,
          ).text14B400.copyWith(color: AppStaticColor.gray),
        ),
        Gap(8.h),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: AppTextStyle(context: ContextLess.context).text14B400,
        ),
      ],
    );
  }

  Widget _buildDescriptionWidget({required String description}) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(8.sp),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(4.dm),
        color: colors(ContextLess.context).accentColor,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            S.of(ContextLess.context).description,
            style: AppTextStyle(context: ContextLess.context).text14B400,
          ),
          Gap(8.h),
          Html(
            data: description,
            style: {
              'body': Style(
                fontSize: FontSize(12.sp),
                color: AppStaticColor.gray,
              ),
            },
          ),
        ],
      ),
    );
  }

  Widget _buildBannerListWidget({required UserAccountDetails profileDetails}) {
    return ListView.builder(
      physics: const NeverScrollableScrollPhysics(),
      padding: EdgeInsets.only(top: 12.h),
      shrinkWrap: true,
      itemCount: profileDetails.banners.length,
      itemBuilder:
          (context, index) => Padding(
            padding: EdgeInsets.only(bottom: 12.h),
            child: ClipRRect(
              clipBehavior: Clip.hardEdge,
              borderRadius: BorderRadius.circular(8.dm),
              child: CachedNetworkImage(
                height: 100.h,
                fit: BoxFit.cover,
                imageUrl: profileDetails.banners[index].thumbnail,
              ),
            ),
          ),
    );
  }

  static final List<String> banners = [
    'https://img.freepik.com/free-vector/modern-violet-color-elegant-wave-style-banner-design_1055-13649.jpg?w=360',
    'https://img.freepik.com/free-vector/modern-abstract-purple-background-with-elegant-elements-vector-illustration_361591-3692.jpg',
  ];

  static final List<Map<String, String>> appLocales = [
    {'key': '🇺🇸 English', 'value': 'en'},
    {'key': '🇮🇶 Iraq', 'value': 'ar'},
  ];
}
