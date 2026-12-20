import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/order/models/order_model.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class OrderCard extends StatefulWidget {
  final Order order;
  final VoidCallback callback;
  const OrderCard({super.key, required this.callback, required this.order});

  @override
  State<OrderCard> createState() => _OrderCardState();
}

class _OrderCardState extends State<OrderCard> {
  @override
  Widget build(BuildContext context) {
    return Material(
      borderRadius: BorderRadius.circular(8.dm),
      color: colors(context).containerColor,
      child: InkWell(
        borderRadius: BorderRadius.circular(8.dm),
        onTap: widget.callback,
        child: Container(
          padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 12.h),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(8.dm),
            color: colors(context).containerColor,
          ),
          child: Column(
            children: [_buildDateWidget(), Gap(12.h), _buildBottomWidget()],
          ),
        ),
      ),
    );
  }

  Widget _buildDateWidget() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 6.w, vertical: 4.h),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(6.dm),
        color: Theme.of(ContextLess.context).scaffoldBackgroundColor,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.start,
        children: [
          Icon(Icons.location_on, size: 12.sp, color: const Color(0xffFF2424)),

          Expanded(
            child: Text(
              '${widget.order.user.address.addressLine}, ${widget.order.user.address.area}',
              //order.estimatedDeliveryDate,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,

              style: AppTextStyle(
                context: ContextLess.context,
              ).text14B400.copyWith(fontSize: 10.sp),
            ),
          ),
          const Spacer(),
          Icon(
            Icons.arrow_forward_ios,
            size: 12.sp,
            color: AppStaticColor.gray,
          ),
        ],
      ),
    );
  }

  Widget _buildBottomWidget() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          widget.order.orderCode,
          style: AppTextStyle(
            context: ContextLess.context,
          ).text14B400.copyWith(fontWeight: FontWeight.w700),
        ),
        Container(height: 10.h, width: 2, color: AppStaticColor.secondary),
        Flexible(
          flex: 2,
          child: Row(
            children: [
              CircleAvatar(
                radius: 14,
                backgroundColor: colors(ContextLess.context).accentColor,
                child: SvgPicture.asset(Assets.svg.bike, width: 16.r),
              ),
              Gap(8.w),
              Expanded(
                child: Text(
                  widget.order.user.name,
                  overflow: TextOverflow.ellipsis,
                  style: AppTextStyle(
                    context: ContextLess.context,
                  ).text14B400.copyWith(fontWeight: FontWeight.w500),
                ),
              ),
            ],
          ),
        ),
        Flexible(flex: 1, child: _statusCard()),
      ],
    );
  }

  Widget _statusCard() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 4.w, vertical: 2.h),
      decoration: BoxDecoration(
        color: GlobalFunction.getOrderStatsusColor(widget.order.orderStatus),
        borderRadius: BorderRadius.circular(6.dm),
      ),
      child: Text(
        widget.order.orderStatus,
        maxLines: 1,
        style: AppTextStyle(context: ContextLess.context).text12B700.copyWith(
          fontWeight: FontWeight.w400,
          color: AppStaticColor.white,
          overflow: TextOverflow.ellipsis,
        ),
      ),
    );
  }
}
