import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/app_bottom_navbar.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/pusher/pusher_controller.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';

class ScaffoldWithNavBar extends ConsumerStatefulWidget {
  final String location;
  final Widget child;
  const ScaffoldWithNavBar({
    super.key,
    required this.location,
    required this.child,
  });

  @override
  ConsumerState<ScaffoldWithNavBar> createState() => _ScaffoldWithNavBarState();
}

class _ScaffoldWithNavBarState extends ConsumerState<ScaffoldWithNavBar> {
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
      ref.read(pusherControllerProvider.notifier).init();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(child: widget.child),
      bottomNavigationBar: AppBottomNavbar(
        bottomItem: getBottomItems(context: context),
        onSelect: (index) {
          _goOtherTab(context, index!);
          ref.read(selectedTabIndexProvider.notifier).state = index;
        },
      ),
    );
  }

  void _goOtherTab(BuildContext context, int index) {
    if (index == _currentIndex) return;
    GoRouter router = GoRouter.of(context);
    String location = getBottomItems(context: context)[index].location;

    setState(() {
      _currentIndex = index;
    });
    router.go(location);
  }
}

List<BottomItem> getBottomItems({required BuildContext context}) {
  return [
    BottomItem(
      icon: Assets.svg.home,
      activeIcon: Assets.svg.activeDashboard,
      name: S.of(context).dashboard,
      location: Routes.dashboard,
    ),
    BottomItem(
      icon: Assets.svg.bag,
      activeIcon: Assets.svg.activeBag,
      name: S.of(context).orders,
      location: Routes.orders,
    ),
    BottomItem(
      icon: Assets.svg.wallet,
      activeIcon: Assets.svg.activeWallet,
      name: S.of(context).wallet,
      location: Routes.wallet,
    ),
    BottomItem(
      icon: Assets.svg.message,
      activeIcon: Assets.svg.activeMessage,
      name: S.of(context).message,
      location: Routes.message,
    ),
    BottomItem(
      icon: Assets.svg.profile,
      activeIcon: Assets.svg.activeProfile,
      name: S.of(context).profile,
      location: Routes.profile,
    ),
  ];
}

final selectedTabIndexProvider = StateProvider<int>((ref) => 0);
