import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';

class CustomMultiDropDownSelection extends ConsumerWidget {
  final String label;
  final bool isRequired;
  final List<dynamic> selectedItems; // List of selected items

  final Function(dynamic item) onRemoveItem; // Callback to handle item removal
  final void Function(TapDownDetails)? onTapDown;
  final bool isValidated; // To show validation error if needed

  const CustomMultiDropDownSelection({
    super.key,
    required this.label,
    required this.selectedItems,
    required this.onRemoveItem,
    required this.isValidated,
    required this.onTapDown,
    this.isRequired = false,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(
              label,
              style: AppTextStyle(
                context: ContextLess.context,
              ).text14B700.copyWith(fontWeight: FontWeight.w500),
            ),
            Visibility(
              visible: isRequired,
              child: const Icon(Icons.star, size: 10, color: Colors.red),
            ),
          ],
        ),
        Gap(8.h),
        Container(
          height: 55.h,
          padding: EdgeInsets.symmetric(vertical: 12.h).copyWith(right: 16.w),
          decoration: BoxDecoration(
            color: colors(ContextLess.context).containerColor,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: colors(
                ContextLess.context,
              ).hintTextColor!.withOpacity(0.3),
            ),
          ),
          child: Row(
            children: [
              Flexible(
                flex: 16,
                fit: FlexFit.tight,
                child: SingleChildScrollView(
                  padding: EdgeInsets.only(left: 16.w),
                  scrollDirection: Axis.horizontal,
                  child:
                      selectedItems.isEmpty
                          ? const Text('Select an option')
                          : Row(
                            children: List.generate(selectedItems.length, (
                              index,
                            ) {
                              var item = selectedItems[index];
                              return Container(
                                margin: EdgeInsets.only(right: 5.w),
                                padding: EdgeInsets.symmetric(
                                  horizontal: 5.w,
                                  vertical: 3.h,
                                ),
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(8.r),
                                  border: Border.all(
                                    color: colors(
                                      ContextLess.context,
                                    ).hintTextColor!.withOpacity(0.3),
                                  ),
                                ),
                                child: Row(
                                  children: [
                                    Text(
                                      item.name,
                                      style: AppTextStyle(
                                        context: ContextLess.context,
                                      ).text14B400.copyWith(
                                        color:
                                            colors(
                                              ContextLess.context,
                                            ).textColor,
                                      ),
                                    ),
                                    Gap(5.w),
                                    GestureDetector(
                                      onTap: () => onRemoveItem(item),
                                      child: Icon(Icons.close, size: 18.sp),
                                    ),
                                  ],
                                ),
                              );
                            }),
                          ),
                ),
              ),
              Flexible(
                flex: 1,
                fit: FlexFit.tight,
                child: GestureDetector(
                  onTapDown: onTapDown,
                  child: SvgPicture.asset(Assets.svg.arrowBottom),
                ),
              ),
            ],
          ),
        ),
        if (!isValidated) ...[
          Gap(8.h),
          Text(
            'Please select at least one option',
            style: AppTextStyle(
              context: context,
            ).text14B400.copyWith(color: colors(context).errorColor),
          ),
        ],
      ],
    );
  }
}
