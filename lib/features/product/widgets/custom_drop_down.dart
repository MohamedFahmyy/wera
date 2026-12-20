import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class CustomDropDown<T> extends StatelessWidget {
  final String name;
  final String title;
  final String hintText;
  final bool isRequired;
  final List<DropdownMenuItem<dynamic>> items;
  final T? initialValue;
  final String? Function(dynamic)? validator;
  final void Function(dynamic)? onChanged;
  const CustomDropDown({
    super.key,
    required this.name,
    required this.title,
    required this.hintText,
    required this.isRequired,
    required this.items,
    required this.validator,
    this.initialValue,
    this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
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
        FormBuilderDropdown(
          name: name,
          autovalidateMode: AutovalidateMode.onUserInteraction,
          style: AppTextStyle(context: context).text16B400,
          initialValue: initialValue,
          decoration: GlobalFunction.inputDecoration(
            hintText: hintText,
            context: context,
            widget: null,
          ).copyWith(
            isDense: true,
            contentPadding: EdgeInsets.symmetric(
              vertical: 16.h,
              horizontal: 16.w,
            ),
          ),
          icon: SvgPicture.asset(Assets.svg.arrowBottom),
          isExpanded: false,
          items: items,
          onChanged: onChanged,
          validator: validator,
        ),
      ],
    );
  }
}
