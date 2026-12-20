import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:go_router/go_router.dart';
import 'package:hive/hive.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/utils/api_client.dart';

class Splash extends ConsumerStatefulWidget {
  const Splash({super.key});

  @override
  ConsumerState<Splash> createState() => _SplashState();
}

class _SplashState extends ConsumerState<Splash> {
  bool isIconVisible = false;

  @override
  void initState() {
    WidgetsBinding.instance.addPostFrameCallback((_) => _init());
    super.initState();
  }

  Future<void> _init() async {
    ref.read(commonServiceProvider.notifier).getMasterData().then((response) {
      if (response?.data.themeColors.primaryColor != null) {
        ref
            .read(hiveServiceProvider)
            .setPrimaryColor(color: response!.data.themeColors.primaryColor);
      }
    });

    final Box settingsBox = await Hive.openBox(AppConstants.appSettingsBox);
    var phone = await settingsBox.get(AppConstants.phone, defaultValue: '');

    await Future.delayed(const Duration(seconds: 3));

    if (!mounted) return;

    if (phone.isNotEmpty) {
      var isActive =
          await ref.read(commonServiceProvider.notifier).checkUser(phone: phone);
      context.go(isActive ? Routes.login : Routes.underReview);
    } else {
      String? token = await ref.read(hiveServiceProvider).getToken();
      ref.read(apiClientProvider).updateToken(token: token ?? '');
      context.go(token != null ? Routes.dashboard : Routes.login);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: colors(context).light,
      body: Center(
        child: Stack(
          alignment: Alignment.center,
          children: [
            /// 🔥 LOGO ANIMATION
            Assets.png.splashLogo
                .image(width: 280.w, height: 300.h)
                .animate()
                .fadeIn(duration: 600.ms)
                .scale(
                  begin: const Offset(0.8, 0.8),
                  end: const Offset(1, 1),
                  curve: Curves.easeOutBack,
                ),

            /// 🔥 WHITE WIPE ANIMATION
            Container(
              height: 100.r,
              width: 280.w,
              color: colors(context).light,
            )
                .animate(delay: 300.ms)
                .fadeIn(duration: 300.ms)
                .scale(
                  begin: const Offset(0.7, 0.7),
                  end: const Offset(1, 1),
                  curve: Curves.easeOutBack,
                )
                .moveX(
                  begin: -120,
                  end: 0,
                  duration: 700.ms,
                  curve: Curves.easeOutCubic,
                )
                .fadeOut(duration: 300.ms),
          ],
        ),
      ),
    );
  }
}
