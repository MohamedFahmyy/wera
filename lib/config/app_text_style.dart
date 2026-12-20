import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';

class AppTextStyle {
  final BuildContext context;
  AppTextStyle({required this.context});

  TextStyle get text24B700 => TextStyle(
    color: colors(context).textColor,
    fontSize: 24.sp,
    fontWeight: FontWeight.w700,
  );
  TextStyle get text16B700 => TextStyle(
    color: colors(context).textColor,
    fontSize: 16.sp,
    fontWeight: FontWeight.w700,
  );
  TextStyle get text16B400 => TextStyle(
    color: colors(context).textColor,
    fontSize: 16.sp,
    fontWeight: FontWeight.w400,
  );
  TextStyle get hintText16B400 => TextStyle(
    color: colors(context).hintTextColor,
    fontSize: 16.sp,
    fontWeight: FontWeight.w400,
  );
  TextStyle get text14B400 => TextStyle(
    color: colors(context).textColor,
    fontSize: 14.sp,
    fontWeight: FontWeight.w400,
  );
  TextStyle get text14B700 => TextStyle(
    color: colors(context).textColor,
    fontSize: 14.sp,
    fontWeight: FontWeight.w700,
  );
  TextStyle get text12B700 => TextStyle(
    color: colors(context).textColor,
    fontSize: 12.sp,
    fontWeight: FontWeight.w700,
  );
}
