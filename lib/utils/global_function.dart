import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
// import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:hive/hive.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/features/order/models/order_model.dart';

class GlobalFunction {
  static void changeStatusBarTheme({required isDark}) {
    SystemChrome.setSystemUIOverlayStyle(
      SystemUiOverlayStyle(
        statusBarColor: isDark ? AppStaticColor.black : AppStaticColor.white,
        statusBarIconBrightness: isDark ? Brightness.light : Brightness.dark,
      ),
    );
  }

  static final GlobalKey<NavigatorState> navigatorKey =
      GlobalKey<NavigatorState>();

  static BuildContext get context => navigatorKey.currentState!.context;

  static void showCustomSnackbar({
    required String message,
    required bool isSuccess,
  }) {
    final snackBar = SnackBar(
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      dismissDirection: DismissDirection.startToEnd,
      backgroundColor:
          isSuccess
              ? colors(navigatorKey.currentState!.context).primaryColor
              : colors(navigatorKey.currentState!.context).errorColor,
      content: Text(message),
    );
    ScaffoldMessenger.of(
      navigatorKey.currentState!.context,
    ).showSnackBar(snackBar);
  }

  // Pick date by Flutter DatePicker
  static Future<String?> pickDate({required BuildContext context}) async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: DateTime.now(),
      firstDate: DateTime(1800),
      lastDate: DateTime(2101),
    );
    if (picked != null) {
      return DateFormat('yyyy-MM-dd').format(picked);
    }
    return null;
  }

  // Pick image from gallery
  static Future<XFile?> pickImageFromGallery() async {
    final picker = ImagePicker();
    final XFile? image = await picker.pickImage(source: ImageSource.gallery);

    return image;
  }

  // Compress image
  static Future<File?> compressedImage(File? image) async {
    try {
      if (image == null) {
        return null;
      }
      if (getSize(image) > 2.0) {
        final String targetPath =
            '${image.path}_compressed.jpg'; // Ensure the compressed file has .jpg extension

        final result = await FlutterImageCompress.compressAndGetFile(
          image.path,
          targetPath,
          quality: 70,
        );

        return result != null ? File(result.path) : image;
      }
      return image;
    } catch (e) {
      debugPrint('Error during image compression: $e');
      return image;
    }
  }

  static double getSize(File image) {
    final int sizeInBytes = image.lengthSync();
    final double sizeInMb = sizeInBytes / (1024 * 1024);
    return sizeInMb;
  }

  // Pick image from camera
  static Future<XFile?> pickImageFromCamera() async {
    final picker = ImagePicker();
    return await picker.pickImage(source: ImageSource.camera);
  }

  static InputDecoration inputDecoration({
    required String hintText,
    required Widget? widget,
    Widget? prefixwidget,
    required BuildContext context,
    Color? fillColor,
    double? borderRadius,
  }) {
    return InputDecoration(
      contentPadding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 8),
      alignLabelWithHint: true,
      hintText: hintText,
      hintStyle: AppTextStyle(
        context: context,
      ).hintText16B400.copyWith(fontSize: 12.sp, fontWeight: FontWeight.w500),
      suffixIcon: widget,
      prefixIcon: prefixwidget,
      filled: true,
      fillColor: fillColor ?? colors(context).containerColor,
      errorStyle: AppTextStyle(
        context: context,
      ).text14B400.copyWith(color: colors(context).errorColor),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(borderRadius ?? 8.r),
        borderSide: BorderSide(
          color: colors(context).hintTextColor!.withOpacity(0.2),
        ),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(borderRadius ?? 8.r),
        borderSide: BorderSide(
          color: colors(context).hintTextColor!.withOpacity(0.2),
          width: 1.5,
        ),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(borderRadius ?? 8.r),
        borderSide: BorderSide(
          color: colors(context).primaryColor!,
          width: 1.5,
        ),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(borderRadius ?? 8.r),
        borderSide: BorderSide(color: colors(context).errorColor!, width: 1.5),
      ),
    );
  }

  static Color getOrderStatsusColor(String status) {
    switch (status.toLowerCase()) {
      case 'pending':
        return AppStaticColor.orange;
      case 'confirm':
        return AppStaticColor.carrotOrange;
      case 'processing':
        return AppStaticColor.primary;
      case 'pickup':
        return AppStaticColor.blue;
      case 'on the way':
        return AppStaticColor.blue;
      case 'delivered':
        return AppStaticColor.green;
      default:
        return AppStaticColor.red;
    }
  }

  static String getFormattedAddress(Address address) {
    return '${address.flatNo}, ${address.addressLine}, ${address.addressLine2}, ${address.area}, ${address.postCode}';
  }

  static String appLocale({required WidgetRef ref}) {
    return ref.read(hiveServiceProvider).getAppLocale();
  }

  static Color getContainerColor() {
    bool isDark = Hive.box(
      AppConstants.appSettingsBox,
    ).get(AppConstants.isDarkTheme, defaultValue: false);

    return isDark ? AppStaticColor.black : AppStaticColor.white;
  }

  static String formatMessageDateTime(DateTime dateTime) {
    try {
      DateTime parsedDate = dateTime.toLocal(); // Convert to local time
      return DateFormat('h:mm a, MMMM dd, yyyy').format(parsedDate);
    } catch (e) {
      return "Invalid date";
    }
  }

  static String formatDeliveryAddress({
    required BuildContext context,
    required Address address,
  }) {
    // Create a list of the address components
    List<String?> addressComponents = [
      address.addressLine,
      address.flatNo,
      address.addressLine2,
      address.area,
      address.postCode,
    ];

    // Filter out null or empty values and join them with a comma
    return addressComponents
        .where(
          (element) => element != null && element.isNotEmpty,
        ) // Filter out null and empty values
        .map((element) => element!) // Safely unwrapping non-null values
        .join(", "); // Join with a comma and a space
  }

  static Color getStatusWidgetColor({
    required BuildContext context,
    required String status,
  }) {
    switch (status.toLowerCase()) {
      case 'pending':
        return AppStaticColor.gray;
      case 'confirm':
        return AppStaticColor.carrotOrange;
      case 'processing':
        return AppStaticColor.blue;
      case 'on the way':
        return AppStaticColor.primary;
      case 'delivered':
        return AppStaticColor.green;
      default:
        return AppStaticColor.red;
    }
  }

  static double getPrice({
    required double currentPrice,
    required double discountPrice,
  }) {
    return discountPrice > 0 ? discountPrice : currentPrice;
  }

  static String price({required String price, required WidgetRef ref}) {
    // var currecy = ref.watch(currencyProvider);

    // final String actualPrice =
    //     (double.parse(price) * currecy.rate).toStringAsFixed(2);
    // if (currecy.position.trim() == 'prefix') {
    //   return '${currecy.symbol}$actualPrice';
    // } else {
    //   return '$actualPrice${currecy.symbol}';
    // }
    return "";
  }

  static Widget getStatusWidget({
    required BuildContext context,
    required String status,
  }) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 5.w, vertical: 5.h),
      decoration: BoxDecoration(
        color: getStatusWidgetColor(context: context, status: status),
        borderRadius: BorderRadius.circular(30.r),
      ),
      child: Center(
        child: Text(
          status.toUpperCase()[0] + status.substring(1),
          style: AppTextStyle(
            context: context,
          ).text14B400.copyWith(fontSize: 12.sp, color: AppStaticColor.white),
        ),
      ),
    );
  }
}
