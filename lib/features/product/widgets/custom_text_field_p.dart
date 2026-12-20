import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class CustomTextFormFieldP extends StatelessWidget {
  final String name;
  final String title;
  final FocusNode? focusNode;
  final TextInputType textInputType;
  final TextEditingController? controller;
  final TextInputAction textInputAction;
  final String? Function(String?)? validator;
  final bool? readOnly;
  final String? initialValue;
  final Widget? widget;
  final bool? obscureText;
  final int? minLines;
  final int? maxLines;
  final bool showName;
  final String hintText;
  final Color? fillColor;
  final bool isRequired;
  const CustomTextFormFieldP({
    super.key,
    required this.name,
    required this.title,
    this.focusNode,
    required this.textInputType,
    this.controller,
    required this.textInputAction,
    required this.validator,
    this.readOnly,
    this.initialValue,
    this.widget,
    this.obscureText,
    this.minLines,
    this.maxLines,
    this.showName = true,
    required this.hintText,
    this.fillColor,
    this.isRequired = false,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (showName)
          Row(
            children: [
              Text(
                title,
                style: AppTextStyle(
                  context: context,
                ).text14B700.copyWith(fontWeight: FontWeight.w500),
              ),
              Visibility(
                visible: isRequired,
                child: const Icon(Icons.star, size: 10, color: Colors.red),
              ),
            ],
          ),
        Gap(8.h),
        AbsorbPointer(
          absorbing: readOnly ?? false,
          child: FormBuilderTextField(
            readOnly: readOnly ?? false,
            textAlign: TextAlign.start,
            minLines: minLines ?? 1,
            maxLines: maxLines ?? 1,
            name: name,
            focusNode: focusNode,
            controller: controller,
            obscureText: obscureText ?? false,
            initialValue: initialValue,
            style: AppTextStyle(context: context).text16B400,
            cursorColor: colors(context).primaryColor,
            decoration: GlobalFunction.inputDecoration(
              hintText: hintText,
              widget: widget,
              context: context,
              fillColor: fillColor,
            ).copyWith(errorMaxLines: 2),
            keyboardType: textInputType,
            textInputAction: textInputAction,
            validator: validator,
          ),
        ),
      ],
    );
  }
}
