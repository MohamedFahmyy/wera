import 'package:flutter/material.dart';
import 'package:flutter_downloader/flutter_downloader.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

void main() async {
  await Hive.initFlutter();
  await Hive.openBox(AppConstants.appSettingsBox);
  await Hive.openBox(AppConstants.authBox);
  await Hive.openBox(AppConstants.userBox);
  await Hive.openBox(AppConstants.cartModelBox);
  await Hive.openBox(AppConstants.authToken);

  await FlutterDownloader.initialize(debug: true, ignoreSsl: false);
  runApp(const ProviderScope(child: MyApp()));
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});
  @override
  Widget build(BuildContext context) {
    return ScreenUtilInit(
      designSize: const Size(390, 844), // XD Design Sizes
      minTextAdapt: true,
      splitScreenMode: true,
      useInheritedMediaQuery: false,
      builder: (context, child) {
        GlobalFunction.changeStatusBarTheme(isDark: false);
        return ValueListenableBuilder(
          valueListenable: Hive.box(AppConstants.appSettingsBox).listenable(),
          builder: (context, box, _) {
            final isDarklTheme =
                box.get(AppConstants.isDarkTheme, defaultValue: false) as bool;
            final primaryColor = box.get(AppConstants.primaryColor);
            if (primaryColor != null) {
              AppStaticColor.primary = hexToColor(primaryColor);
            }
            final appLocal = box.get(AppConstants.appLocal, defaultValue: 'ar');
            return MaterialApp.router(
              debugShowCheckedModeBanner: false,
              theme: getAppTheme(context: context, isDarkTheme: isDarklTheme),
              title: 'Souq AL-Ashar Shops',
              routerConfig: goRouter,
              locale: Locale(appLocal),
              localizationsDelegates: const [
                S.delegate,
                GlobalMaterialLocalizations.delegate,
                GlobalWidgetsLocalizations.delegate,
                GlobalCupertinoLocalizations.delegate,
              ],
              supportedLocales: S.delegate.supportedLocales,
            );
          },
        );
      },
    );
  }
}

Color hexToColor(String hexString) {
  final buffer = StringBuffer();
  if (hexString.length == 6 || hexString.length == 7) buffer.write('ff');
  buffer.write(hexString.replaceFirst('#', ''));
  return Color(int.parse(buffer.toString(), radix: 16));
}
