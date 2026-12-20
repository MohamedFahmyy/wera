import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:ready_ecommerce/config/app_constants.dart';
import 'package:ready_ecommerce/routes.dart';
import 'package:ready_ecommerce/utils/context_less_navigation.dart';

import '../../../config/app_text_style.dart';
import '../../../controllers/market_zone/market_zone_shop_controller.dart';
import '../../../generated/l10n.dart';

class ShopListScreen extends ConsumerStatefulWidget {
  final int? zoneId;
  final int? categoryId;
  final String zoneName;
  final String zoneImage;
  final bool? isFromcategory;
  const ShopListScreen({
    super.key,
    this.zoneId,
    this.categoryId,
    required this.zoneName,
    required this.zoneImage,
    this.isFromcategory,
  });

  @override
  ConsumerState<ShopListScreen> createState() => _ShopListScreenState();
}

class _ShopListScreenState extends ConsumerState<ShopListScreen>
    with TickerProviderStateMixin {
  TabController? _tabController;
  bool isGrid = true;

  @override
  void initState() {
    super.initState();

    WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
      if (widget.zoneId != null) {
        ref
            .read(marketZoneShopControllerProvider.notifier)
            .getMarketShopZones(zoneId: widget.zoneId!);
      } else {
        ref
            .read(marketZoneShopControllerProvider.notifier)
            .fetchShopListByCategory(widget.categoryId ?? 0);
      }
    });
  }

  void _initTabController(int length) {
    _tabController?.dispose();
    _tabController = TabController(length: length, vsync: this);

    _tabController?.addListener(() {
      if (_tabController!.indexIsChanging) return;
      final state = ref.read(marketZoneShopControllerProvider);
      final categories = state.categories ?? [];
      if (_tabController!.index == 0) {
        // "ALL" tab
        if (widget.zoneId != null) {
          ref
              .read(marketZoneShopControllerProvider.notifier)
              .getMarketShopZones(zoneId: widget.zoneId!);
        } else {
          ref
              .read(marketZoneShopControllerProvider.notifier)
              .fetchShopListByCategory(widget.categoryId ?? 0);
        }
      } else {
        // category tab
        final selectedCategory = categories[_tabController!.index - 1];
        final categoryId = selectedCategory.id ?? 0;

        if (widget.zoneId != null) {
          ref
              .read(marketZoneShopControllerProvider.notifier)
              .fetchByCategory(widget.zoneId!, categoryId);
        } else {
          ref
              .read(marketZoneShopControllerProvider.notifier)
              .fetchShopListByCategory(categoryId);
        }
      }
    });
  }

  @override
  void dispose() {
    _tabController?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(marketZoneShopControllerProvider);
    print("Bd $state");

    if (state.isLoading) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    if (state.error != null) {
      return Scaffold(
        body: Center(child: Text("Error: ${state.error}")),
      );
    }
    Future.delayed(Duration(milliseconds: 800), () {});

    final categories = state.categories ?? [];
    final shops = state.shops ?? [];
    print("helloto $categories");

    // Initialize TabController only once when categories are loaded
    if (_tabController?.length != categories.length + 1) {
      _initTabController(categories.length + 1);
    }

    return SafeArea(
      child: Scaffold(
        body: Column(
          children: [
            Stack(
              children: [
                Image.network(
                  widget.zoneImage,
                  height: 84, // little bigger so text fits well
                  width: MediaQuery.of(context).size.width,
                  fit: BoxFit.cover,
                ),
                Container(
                  height: 84,
                  width: double.infinity,
                  color: const Color(0xC4000000), // #000000C4 overlay
                ),
                Padding(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 2),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      GestureDetector(
                          onTap: () {
                            Navigator.pop(context);
                          },
                          child: const Icon(Icons.arrow_back,
                              color: Colors.white)),

                      const SizedBox(width: 8),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Gap(10.h),
                          Text(
                            widget.zoneName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.bold,
                                fontSize: 15),
                          ),
                          Text(
                            "${shops.length} ${S.of(context).shops}",
                            style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w500,
                                fontSize: 14),
                          ),
                        ],
                      ),
                      const Spacer(),

                      // liquied Glass button
                      GestureDetector(
                        onTap: () {
                          setState(() {
                            isGrid = !isGrid;
                          });
                        },
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: BackdropFilter(
                            filter: ImageFilter.blur(sigmaX: 25, sigmaY: 25),
                            child: Container(
                              height: 60,
                              width: 60,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(
                                color: Colors.white.withOpacity(0.1),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: Colors.white.withOpacity(0.2),
                                  width: 1,
                                ),
                              ),
                              child: Image.asset(
                                isGrid
                                    ? "assets/png/gridtwo.png"
                                    : "assets/png/grid.png",
                                width: 30,
                                height: 30,
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            Gap(6.h),

            /// TabBar
            Container(
              height: 64,
              width: double.infinity,
              color: const Color(0xffF6F7F9),
              child: TabBar(
                dividerColor: Colors.transparent,
                tabAlignment: TabAlignment.center,
                indicatorSize: TabBarIndicatorSize.label,
                controller: _tabController,
                isScrollable: true,
                indicator: BoxDecoration(
                  border:
                      Border.all(color: const Color(0xffD78C37), width: 1.5),
                  borderRadius: BorderRadius.circular(8),
                ),
                labelPadding:
                    const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
                tabs: [
                  // static "ALL"
                  Tab(
                    child: Padding(
                      padding: const EdgeInsets.only(left: 2, right: 2),
                      child: Container(
                        alignment: Alignment.center,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 12, vertical: 8),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black12,
                              blurRadius: 3,
                            ),
                          ],
                        ),
                        child: Text(S.of(context).alls,
                            style: TextStyle(color: Colors.black)),
                      ),
                    ),
                  ),
                  ...categories.map((category) {
                    return Tab(
                      child: Padding(
                        padding: const EdgeInsets.only(left: 2, right: 2),
                        child: Container(
                          alignment: Alignment.center,
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 8),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(8),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black12,
                                blurRadius: 3,
                              ),
                            ],
                          ),
                          child: Row(
                            children: [
                              Image.network(
                                category.thumbnail ?? "",
                                height: 30,
                                width: 30,
                                fit: BoxFit.cover,
                              ),
                              const SizedBox(width: 8),
                              Text(
                                category.name ?? "",
                                style: const TextStyle(color: Colors.black),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
                ],
              ),
            ),
            Gap(12.h),

            /// Shop List
            Expanded(
              child: isGrid
                  ? GridView.builder(
                      padding: const EdgeInsets.all(10),
                      itemCount: shops.length,
                      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 2,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        mainAxisExtent: 173.h,
                      ),
                      itemBuilder: (context, index) {
                        final shop = shops[index];
                        return GestureDetector(
                          onTap: () {
                            context.nav.pushNamed(
                              Routes.getShopViewRouteName(
                                  AppConstants.appServiceName),
                              arguments: shop.id,
                            );
                          },
                          child: Container(
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                              boxShadow: [
                                BoxShadow(
                                  color:
                                      const Color(0xff000000).withOpacity(0.1),
                                  blurRadius: 6,
                                  offset: const Offset(0, 2),
                                ),
                              ],
                            ),
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.center,
                              children: [
                                Stack(
                                  alignment: Alignment.bottomCenter,
                                  children: [
                                    ClipOval(
                                      child: shop.logo != null
                                          ? Image.network(
                                              shop.logo!,
                                              height: 60,
                                              width: 60,
                                              fit: BoxFit.cover,
                                            )
                                          : Image.asset(
                                              "assets/png/bodershop.png",
                                              height: 60,
                                              width: 60,
                                              fit: BoxFit.cover,
                                            ),
                                    ),
                                    Positioned(
                                      bottom: -4,
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(
                                            horizontal: 6, vertical: 2),
                                        decoration: BoxDecoration(
                                          color: Colors.white,
                                          borderRadius:
                                              BorderRadius.circular(20),
                                          boxShadow: [
                                            BoxShadow(
                                              color:
                                                  Colors.black.withOpacity(0.1),
                                              blurRadius: 4,
                                              offset: Offset(0, 1),
                                            ),
                                          ],
                                        ),
                                        child: Row(
                                          children: [
                                            Icon(Icons.star,
                                                color: Colors.orange, size: 14),
                                            SizedBox(width: 2),
                                            Text(
                                              shop.rating?.toStringAsFixed(1) ??
                                                  "0.0",
                                              style: TextStyle(
                                                fontSize: 12,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Text(shop.name ?? "Shop Name",
                                    style: AppTextStyle(context).buttonText,
                                    textAlign: TextAlign.center),
                                const SizedBox(height: 4),
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                            overflow: TextOverflow.ellipsis,
                                            " ${shop.totalProducts ?? 0}\nShop Items",
                                            style:
                                                AppTextStyle(context).bodyText),
                                      ],
                                    ),
                                    Container(
                                        width: 1,
                                        height: 12,
                                        color: Colors.grey.shade300),
                                    Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.end,
                                      children: [
                                        Text(
                                            overflow: TextOverflow.ellipsis,
                                            " ${shop.totalCategories ?? 0}\n Categories",
                                            style:
                                                AppTextStyle(context).bodyText),
                                      ],
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(12),
                      itemCount: shops.length,
                      separatorBuilder: (_, __) => const Divider(
                        thickness: 1,
                        color: Colors.black12,
                      ),
                      itemBuilder: (context, index) {
                        final shop = shops[index];
                        return GestureDetector(
                          onTap: () {
                            context.nav.pushNamed(
                              Routes.getShopViewRouteName(
                                  AppConstants.appServiceName),
                              arguments: shop.id,
                            );
                          },
                          child: Container(
                            width: double.infinity,
                            color: Colors.white,
                            child: Padding(
                              padding:
                                  const EdgeInsets.symmetric(horizontal: 16),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Container(
                                    height: 64.h,
                                    width: 65.w,
                                    decoration: BoxDecoration(
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                          color: Color(0xffD78C37), width: 1.5),
                                    ),
                                    child: ClipOval(
                                      child: shop.logo != null
                                          ? Image.network(
                                              shop.logo!,
                                              fit: BoxFit.cover,
                                              width: 100,
                                              height: 100,
                                            )
                                          : Image.asset(
                                              "assets/png/bodershop.png",
                                              fit: BoxFit.cover,
                                              width: 100,
                                              height: 100,
                                            ),
                                    ),
                                  ),
                                  Gap(10.w),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Text(shop.name ?? "Shop Name",
                                                style: AppTextStyle(context)
                                                    .buttonText),
                                            Spacer(),
                                            Image.asset(
                                              "assets/png/arrowright.png",
                                              height: 24.h,
                                              width: 24.w,
                                            ),
                                          ],
                                        ),
                                        Gap(12.h),
                                        Row(
                                          children: [
                                            Text(
                                                "${shop.totalProducts ?? 0} Items | ${shop.totalCategories ?? 0} Categories",
                                                style: AppTextStyle(context)
                                                    .bodyTextSmall),
                                            Gap(50.w),
                                            Image.asset(
                                              "assets/png/start.png",
                                              height: 24.h,
                                              width: 24.w,
                                            ),
                                            Gap(4.w),
                                            Text(
                                                shop.rating
                                                        ?.toStringAsFixed(1) ??
                                                    "0.0",
                                                style: AppTextStyle(context)
                                                    .bodyText),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
