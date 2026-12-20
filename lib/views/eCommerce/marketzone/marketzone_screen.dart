import 'package:badges/badges.dart' as badges;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:hive/hive.dart';
import 'package:ready_ecommerce/config/app_constants.dart';
import 'package:ready_ecommerce/controllers/eCommerce/cart/cart_controller.dart';
import 'package:ready_ecommerce/controllers/market_zone/market_zone_controller.dart';
import 'package:ready_ecommerce/generated/l10n.dart';
import 'package:ready_ecommerce/routes.dart';
import 'package:ready_ecommerce/utils/context_less_navigation.dart';
import 'package:ready_ecommerce/views/eCommerce/marketzoneshop/market_zone_shop.dart';

import '../../../config/theme.dart';
import '../../../gen/assets.gen.dart';
import '../../../models/eCommerce/marketZoneModel/market_zone_model.dart';

class MarketZoneScreen extends ConsumerStatefulWidget {
  const MarketZoneScreen({super.key});

  @override
  ConsumerState<MarketZoneScreen> createState() => _MarketZoneScreenState();
}

class _MarketZoneScreenState extends ConsumerState<MarketZoneScreen> {
  bool isGridView = true;

  @override
  void initState() {
    super.initState();
    // Fetch market zones when screen loads
    Future.microtask(
        () => ref.read(marketZoneControllerProvider.notifier).getMarketZones());
  }

  @override
  Widget build(BuildContext context) {
    final marketZonesAsync = ref.watch(marketZoneControllerProvider);

    return Scaffold(
      appBar: AppBar(
        scrolledUnderElevation: 0.0,
        elevation: 0,
        automaticallyImplyLeading: false,
        title: Text(
          S.of(context).maketZone,
          style: TextStyle(
            color: Color(0xff06161C),
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
        actions: [
          Consumer(
            builder: (context, ref, _) {
              final cartItems = ref.watch(cartController).cartItems;
              return GestureDetector(
                onTap: () {
                  context.nav.pushNamed(
                    Routes.getMyCartViewRouteName(AppConstants.appServiceName),
                    arguments: [false, false],
                  );
                },
                child: Padding(
                  padding: const EdgeInsets.only(right: 8.0),
                  child: badges.Badge(
                    showBadge: cartItems.isNotEmpty, // empty হলে badge hide হবে
                    position: badges.BadgePosition.topEnd(top: 0, end: 3),
                    badgeStyle: const badges.BadgeStyle(
                      badgeColor: Colors.red,
                      borderSide: BorderSide(color: Colors.white, width: 1.5),
                    ),
                    badgeContent: Text(
                      cartItems.length.toString(),
                      style: const TextStyle(color: Colors.white, fontSize: 10),
                    ),
                    child: IconButton(
                      icon: SvgPicture.asset(
                        'assets/svg/inactive_bag.svg',
                        color: const Color(0xff687387),
                        height: 24,
                        width: 24,
                      ),
                      onPressed: () {
                        context.nav.pushNamed(
                          Routes.getMyCartViewRouteName(
                              AppConstants.appServiceName),
                          arguments: [false, false],
                        );
                      },
                    ),
                  ),
                ),
              );
            },
          ),

          // grid/list toggle button
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8),
            child: GestureDetector(
              onTap: () {
                setState(() {
                  isGridView = !isGridView;
                });
              },
              child: Container(
                alignment: Alignment.center,
                height: 32,
                width: 32,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(8),
                  color: const Color(0xffFCF8EE),
                ),
                child: Image.asset(
                  isGridView ? "assets/png/gridtwo.png" : "assets/png/grid.png",
                  height: 24,
                  width: 24,
                ),
              ),
            ),
          ),
        ],
      ),

      //   actions: [
      //     GestureDetector(
      //       onTap: () {
      //         context.nav.pushNamed(
      //           Routes.getMyCartViewRouteName(AppConstants.appServiceName),
      //           arguments: [false, false],
      //         );
      //       },
      //       child: Padding(
      //         padding: const EdgeInsets.only(right: 8.0),
      //         child: badges.Badge(
      //           position: badges.BadgePosition.topEnd(top: 0, end: 3),
      //           badgeStyle: badges.BadgeStyle(
      //             badgeColor: Colors.red,
      //             borderSide: BorderSide(color: Colors.white, width: 1.5),
      //           ),
      //           badgeContent: const Text(
      //             '1',
      //             style: TextStyle(color: Colors.white, fontSize: 10),
      //           ),
      //           child: IconButton(
      //             icon: SvgPicture.asset(
      //               'assets/svg/inactive_bag.svg',
      //               color: Color(0xff687387),
      //               height: 24,
      //               width: 24,
      //             ),
      //             onPressed: () {},
      //           ),
      //         ),
      //       ),
      //     ),
      //     Padding(
      //       padding: const EdgeInsets.symmetric(horizontal: 8),
      //       child: GestureDetector(
      //         onTap: () {
      //           setState(() {
      //             isGridView = !isGridView;
      //           });
      //         },
      //         child: Container(
      //           alignment: Alignment.center,
      //           height: 32,
      //           width: 32,
      //           decoration: BoxDecoration(
      //             borderRadius: BorderRadius.circular(8),
      //             color: const Color(0xffFCF8EE),
      //           ),
      //           child: Image.asset(
      //             isGridView ? "assets/png/gridtwo.png" : "assets/png/grid.png",
      //             height: 24,
      //             width: 24,
      //           ),
      //         ),
      //       ),
      //     ),
      //   ],
      // ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: marketZonesAsync.when(
          data: (zones) => isGridView
              ? MarketZoneGrid(zones: zones)
              : MarketZoneList(zones: zones),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (e, _) => Center(child: Text('Error: $e')),
        ),
      ),
    );
  }
}

// List View
class MarketZoneList extends StatelessWidget {
  final List<MarketZones> zones;
  const MarketZoneList({super.key, required this.zones});

  @override
  Widget build(BuildContext context) {
    bool isArabic = Localizations.localeOf(context).languageCode == 'ar';
    return ListView.builder(
      padding: const EdgeInsets.all(4),
      itemCount: zones.length,
      itemBuilder: (context, index) {
        final zone = zones[index];
        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: const [
              BoxShadow(
                blurRadius: 4,
                spreadRadius: 2,
                offset: Offset(0, 2),
                color: Color(0xffDBDBDD),
              )
            ],
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: const BorderRadius.all(Radius.circular(8)),
                child: Image.network(
                  zone.thumbnail ?? '',
                  height: 112,
                  width: 112,
                  fit: BoxFit.cover,
                ),
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 8, 8, 8),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        zone.name ?? '',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14.sp,
                        ),
                      ),
                      SizedBox(height: 6.h),
                      Text(
                        zone.description ?? '',
                        style: TextStyle(
                          fontSize: 12.sp,
                          fontWeight: FontWeight.w400,
                          color: Color(0xff565F73),
                        ),
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                      ),
                      SizedBox(height: 3.h),
                      GestureDetector(
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => ShopListScreen(
                                  zoneId: zone.id,
                                  zoneName: zone.name ?? '',
                                  zoneImage: zone.thumbnail ?? ''),
                            ),
                          );
                        },
                        child: Row(
                          children: [
                            Text(
                              S.of(context).exploreZone,
                              style: TextStyle(
                                color: Color(0xffD78C37),
                                fontSize: 12.sp,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            const Spacer(),
                            SvgPicture.asset(
                              isArabic
                                  ? Assets.svg.arrowLeft
                                  : Assets.svg.arrowRight,
                              colorFilter: ColorFilter.mode(
                                colors(context).primaryColor!,
                                BlendMode.srcIn,
                              ),
                            )
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

// Gridview
class MarketZoneGrid extends StatelessWidget {
  final List<MarketZones> zones;
  const MarketZoneGrid({super.key, required this.zones});

  @override
  Widget build(BuildContext context) {
    bool isArabic = Localizations.localeOf(context).languageCode == 'ar';
    final box = Hive.box(AppConstants.appSettingsBox);
    final appLocal = box.get(AppConstants.appLocal);
    return GridView.builder(
      shrinkWrap: true,
      padding: const EdgeInsets.all(3),
      itemCount: zones.length,
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        mainAxisSpacing: 10.h,
        crossAxisSpacing: 10.h,
        mainAxisExtent: 240.h,
      ),
      itemBuilder: (context, index) {
        final zone = zones[index];

        return Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: const [
              BoxShadow(
                blurRadius: 4,
                spreadRadius: 2,
                offset: Offset(0, 2),
                color: Color(0xffDBDBDD),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: const BorderRadius.all(Radius.circular(8)),
                child: Image.network(
                  zone.thumbnail ?? '',
                  height: 100,
                  width: double.infinity,
                  fit: BoxFit.cover,
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(8.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      zone.name ?? '',
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 14.sp,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    SizedBox(height: 4.sp),
                    Text(
                      zone.description ?? '',
                      style: TextStyle(
                        fontSize: 12.sp,
                        fontWeight: FontWeight.w400,
                        color: Color(0xff565F73),
                      ),
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                    ),
                    SizedBox(height: 8.h),
                    GestureDetector(
                      onTap: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => ShopListScreen(
                              zoneId: zone.id,
                              zoneName: zone.name ?? '',
                              zoneImage: zone.thumbnail ?? '',
                            ),
                          ),
                        );
                      },
                      child: Row(
                        children: [
                          Text(
                            S.of(context).exploreZone,
                            style: TextStyle(
                              color: Color(0xffD78C37),
                              fontWeight: FontWeight.w600,
                              fontSize: 12.sp,
                            ),
                          ),
                          const Spacer(),
                          // Image.asset("assets/png/arrowright.png", height: 20)
                          SvgPicture.asset(
                            isArabic
                                ? Assets.svg.arrowLeft
                                : Assets.svg.arrowRight,
                            colorFilter: ColorFilter.mode(
                              colors(context).primaryColor!,
                              BlendMode.srcIn,
                            ),
                          )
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
    );
  }
}
