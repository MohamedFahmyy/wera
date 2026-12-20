import 'package:calendar_date_picker2/calendar_date_picker2.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_button.dart';
import 'package:razin_commerce_seller_flutter/features/order/models/order_filter_model.dart';
import 'package:razin_commerce_seller_flutter/features/order/providers/order_provider.dart';
import 'package:razin_commerce_seller_flutter/features/order/screens/orders.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';

class CustomDatePicker extends ConsumerStatefulWidget {
  const CustomDatePicker({super.key});

  @override
  ConsumerState<CustomDatePicker> createState() => _CustomDatePickerState();
}

class _CustomDatePickerState extends ConsumerState<CustomDatePicker> {
  @override
  Widget build(BuildContext context) {
    return Dialog(
      backgroundColor: colors(context).containerColor,
      surfaceTintColor: colors(context).containerColor,
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _buildHeaderWidget(context: context, ref: ref),
            Divider(
              height: 0,
              color: colors(context).accentColor,
              thickness: 2,
            ),
            _buildBodyWidget(context: context, ref: ref),
            Gap(20.h),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaderWidget({
    required BuildContext context,
    required WidgetRef ref,
  }) {
    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: 20.w,
      ).copyWith(bottom: 20.h, top: 12.h),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              IconButton(
                padding: EdgeInsets.zero,
                visualDensity: VisualDensity.compact,
                onPressed: () {
                  ref.refresh(selectedDateFilter.notifier).state;
                  ref.refresh(startDate.notifier).state;
                  ref.refresh(endDate.notifier).state;
                  GoRouter.of(context).pop(context);
                },
                icon: Icon(
                  Icons.close,
                  color: colors(context).textColor,
                  size: 28.sp,
                ),
              ),
              GestureDetector(
                onTap: () {
                  ref.read(selectedDateFilter.notifier).state = null;
                  ref.read(startDate.notifier).state = null;
                  ref.read(endDate.notifier).state = null;
                  ref.refresh(selectedDatesProvider.notifier).state = [];
                },
                child: Text(
                  S.of(context).reset,
                  style: AppTextStyle(context: context).text14B400.copyWith(
                    fontWeight: FontWeight.w500,
                    color: AppStaticColor.red,
                  ),
                ),
              ),
            ],
          ),
          Gap(20.h),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              //'Mon, Aug 17'
              Text(
                DateFormat('EEE, MMM d').format(DateTime.now()),
                style: AppTextStyle(
                  context: context,
                ).text24B700.copyWith(fontSize: 28.sp),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildBodyWidget({
    required BuildContext context,
    required WidgetRef ref,
  }) {
    return Column(
      children: [
        SizedBox(
          child: CalendarDatePicker2(
            config: CalendarDatePicker2WithActionButtonsConfig(
              calendarType: CalendarDatePicker2Type.range,
              firstDate: DateTime(2020),
              lastDate: DateTime.now(),
              calendarViewMode: CalendarDatePicker2Mode.day,
              lastMonthIcon: Icon(
                Icons.chevron_left,
                color: colors(context).textColor,
              ),
              nextMonthIcon: Icon(
                Icons.chevron_right,
                color: colors(context).textColor,
              ),
              yearTextStyle: AppTextStyle(context: context).text14B700,
              selectedYearTextStyle: AppTextStyle(context: context).text14B700,
              controlsTextStyle: AppTextStyle(context: context).text16B700,
              weekdayLabelTextStyle: AppTextStyle(context: context).text12B700,
              dayTextStyle: AppTextStyle(context: context).text14B400,
              disabledDayTextStyle: AppTextStyle(
                context: context,
              ).text14B400.copyWith(color: AppStaticColor.gray),
              selectedDayTextStyle: AppTextStyle(
                context: context,
              ).text12B700.copyWith(
                fontWeight: FontWeight.w500,
                color: AppStaticColor.white,
              ),
            ),
            value: ref.watch(selectedDatesProvider),
            onDisplayedMonthChanged: (v) {},
            onValueChanged: (date) {
              ref.read(startDate.notifier).state = DateFormat(
                'yyyy-MM-dd',
              ).format(date.first);
              ref.read(endDate.notifier).state = DateFormat(
                'yyyy-MM-dd',
              ).format(date.last);
              ref.refresh(selectedDateFilter.notifier).state;
              ref.read(selectedDatesProvider.notifier).state = date;
            },
          ),
        ),
        SizedBox(
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 20.w),
            child: Column(
              children: [
                Divider(
                  height: 0,
                  color: colors(context).accentColor,
                  thickness: 2,
                ),
              ],
            ),
          ),
        ),
        Gap(10.h),
        GridView.count(
          padding: EdgeInsets.symmetric(horizontal: 10.w),
          physics: const NeverScrollableScrollPhysics(),
          shrinkWrap: true,
          crossAxisCount: 2,
          childAspectRatio: 6.sp,
          crossAxisSpacing: 20.sp,
          mainAxisSpacing: 12.sp,
          children: List.generate(
            filterOption(context: context).length,
            (index) => Row(
              children: [
                Radio(
                  value: filterOption(context: context)[index]['key'],
                  groupValue: ref.watch(selectedDateFilter),
                  onChanged: (v) {
                    if (ref.read(startDate) != null) {
                      ref.refresh(startDate.notifier).state;
                      ref.refresh(endDate.notifier).state;
                    }
                    ref.read(selectedDateFilter.notifier).state = v!;
                  },
                  fillColor: WidgetStateProperty.resolveWith<Color>((state) {
                    if (state.contains(WidgetState.selected)) {
                      return colors(context).primaryColor!;
                    } else if (state.contains(WidgetState.disabled)) {
                      return AppStaticColor.gray;
                    } else {
                      return AppStaticColor.gray;
                    }
                  }),
                  activeColor: colors(context).primaryColor,
                ),
                Text(
                  filterOption(context: context)[index]['name'] ?? '',
                  style: AppTextStyle(
                    context: context,
                  ).text14B400.copyWith(fontWeight: FontWeight.w500),
                ),
              ],
            ),
          ),
        ),
        Gap(30.h),
        Padding(
          padding: EdgeInsets.symmetric(horizontal: 20.w),
          child: Row(
            children: [
              Flexible(
                flex: 1,
                child: SizedBox(
                  height: 54.h,
                  child: CustomButton(
                    color: colors(context).accentColor,
                    textColor: colors(context).textColor,
                    buttonName: S.of(context).cancel,
                    onTap: () {
                      ref.refresh(selectedDateFilter.notifier).state;
                      ref.refresh(startDate.notifier).state;
                      ref.refresh(endDate.notifier).state;
                      GoRouter.of(context).pop(context);
                    },
                  ),
                ),
              ),
              Gap(20.w),
              Flexible(
                flex: 1,
                child: SizedBox(
                  height: 54.h,
                  child: CustomButton(
                    buttonName: S.of(context).apply,
                    onTap: () {
                      ref
                          .read(orderServiceProvider.notifier)
                          .getOrders(
                            filter: OrderFilterModel(
                              page: 1,
                              perPage: 1,
                              status: ref.read(selectedOrderStatusProvider),
                              startDate: ref.read(startDate),
                              endDate: ref.read(endDate) ?? ref.read(startDate),
                              filterType: ref.read(selectedDateFilter),
                            ),
                          );
                      ref.refresh(selectedDateFilter.notifier).state;
                      ref.refresh(startDate.notifier).state;
                      ref.refresh(endDate.notifier).state;
                      GoRouter.of(context).pop(context);
                    },
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  // String formattedDate({required DateTime date}) {
  List<Map<String, String>> filterOption({required BuildContext context}) {
    return [
      {"key": "today", "name": S.of(context).today},
      {"key": "this_week", "name": S.of(context).thisWeek},
      {"key": "last_week", "name": S.of(context).lastWeek},
      {"key": "this_month", "name": S.of(context).thisMonth},
      {"key": "last_month", "name": S.of(context).lastMonth},
      {"key": "this_year", "name": S.of(context).thisYear},
      {"key": "last_year", "name": S.of(context).lastYear},
    ];
  }
}

final startDate = StateProvider<String?>((ref) => null);
final endDate = StateProvider<String?>((ref) => null);
final selectedDateFilter = StateProvider<String?>((ref) => null);
final selectedDatesProvider = StateProvider<List<DateTime?>>((ref) => []);
