// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/order/models/order_filter_model.dart';
import 'package:razin_commerce_seller_flutter/features/order/models/order_model.dart';
import 'package:razin_commerce_seller_flutter/features/order/providers/order_provider.dart';
import 'package:razin_commerce_seller_flutter/features/order/screens/orders.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class PendingOrderCard extends StatefulWidget {
  final Order order;
  final VoidCallback callback;
  const PendingOrderCard({
    super.key,
    required this.callback,
    required this.order,
  });

  @override
  State<PendingOrderCard> createState() => _PendingOrderCardState();
}

class _PendingOrderCardState extends State<PendingOrderCard> {
  bool cancelLoading = false;
  bool confirmLoading = false;
  @override
  Widget build(BuildContext context) {
    return Material(
      color: colors(context).containerColor,
      borderRadius: BorderRadius.circular(12.sp),
      child: InkWell(
        onTap: widget.callback,
        borderRadius: BorderRadius.circular(12.sp),
        child: Container(
          padding: EdgeInsets.symmetric(
            horizontal: 16.w,
          ).copyWith(top: 12.h, bottom: 8.h),
          decoration: BoxDecoration(borderRadius: BorderRadius.circular(12.sp)),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              _buildDataWidget(),
              Gap(4.h),
              _buildOrderInfoRow(),
              Gap(12.h),
              _buildDotDividerWidget(),
              Gap(8.h),
              _buildBottomWidget(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildDataWidget() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 6.w, vertical: 4.h),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(6.dm),
        color: Theme.of(context).scaffoldBackgroundColor,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            widget.order.orderPlaced,
            style: AppTextStyle(
              context: context,
            ).text14B400.copyWith(fontSize: 10.sp),
          ),
          Icon(
            Icons.arrow_forward_ios,
            size: 12.sp,
            color: AppStaticColor.gray,
          ),
        ],
      ),
    );
  }

  Widget _buildOrderInfoRow() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildInfoColumn(
          key: S.of(context).orderId,
          value: widget.order.orderCode,
        ),
        _buildInfoColumn(
          key: S.of(context).orderAmount,
          value: '\$${widget.order.amount}',
        ),
        _buildInfoColumn(
          key: S.of(context).paymentMethod,
          value: widget.order.paymentMethod,
        ),
      ],
    );
  }

  Widget _buildInfoColumn({required String key, required String value}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          key,
          style: AppTextStyle(context: context).text14B400.copyWith(
            fontSize: 10.sp,
            color: AppStaticColor.lightGray,
          ),
        ),
        Gap(4.h),
        Text(
          value,
          style: AppTextStyle(
            context: context,
          ).text14B400.copyWith(fontSize: 12.sp, fontWeight: FontWeight.w700),
        ),
      ],
    );
  }

  Widget _buildDotDividerWidget() {
    return Row(
      children: List.generate(
        150 ~/ 3,
        (index) => Expanded(
          child: Container(
            color:
                index % 2 == 0
                    ? AppStaticColor.lightGray.withOpacity(0.5)
                    : colors(ContextLess.context).containerColor,
            height: 1,
          ),
        ),
      ),
    );
  }

  Widget _buildBottomWidget() {
    return Consumer(
      builder: (context, ref, _) {
        return Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Flexible(
              flex: 1,
              fit: FlexFit.tight,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    S.of(context).location,
                    style: AppTextStyle(context: context).text14B400.copyWith(
                      fontSize: 10.sp,
                      color: AppStaticColor.lightGray,
                    ),
                  ),
                  Text(
                    '${widget.order.user.address.addressLine}, ${widget.order.user.address.area}',
                    overflow: TextOverflow.ellipsis,
                    style: AppTextStyle(
                      context: context,
                    ).text14B400.copyWith(fontSize: 12.sp),
                  ),
                ],
              ),
            ),
            Flexible(
              flex: 1,
              fit: FlexFit.tight,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  cancelLoading
                      ? const CircularProgressIndicator()
                      : _buildButton(
                        buttonText: S.of(context).cancel,
                        textColor:
                            colors(
                              GlobalFunction.navigatorKey.currentContext,
                            ).errorColor!,
                        isBorder: true,
                        buttonColor:
                            colors(ContextLess.context).containerColor!,
                        callback: () {
                          setState(() {
                            cancelLoading = true;
                          });
                          ref
                              .read(orderStatusProvider.notifier)
                              .updateOrderStatus(
                                orderId: widget.order.id,
                                status: Status.cancel.name,
                              )
                              .then(
                                (response) => [
                                  setState(() {
                                    cancelLoading = false;
                                  }),
                                  GlobalFunction.showCustomSnackbar(
                                    message: response.message,
                                    isSuccess: response.status,
                                  ),
                                  ref
                                      .read(orderServiceProvider.notifier)
                                      .getOrders(
                                        filter: OrderFilterModel(
                                          page: 1,
                                          perPage: 20,
                                          status: ref.read(
                                            selectedOrderStatusProvider,
                                          ),
                                        ),
                                      ),
                                ],
                              );
                        },
                      ),
                  Gap(8.w),
                  confirmLoading
                      ? const CircularProgressIndicator()
                      : _buildButton(
                        buttonText: S.of(context).confirm,
                        textColor:
                            colors(
                              GlobalFunction.navigatorKey.currentContext,
                            ).light!,
                        isBorder: false,
                        buttonColor: AppStaticColor.green,
                        callback: () {
                          setState(() {
                            confirmLoading = true;
                          });
                          ref
                              .read(orderStatusProvider.notifier)
                              .updateOrderStatus(
                                orderId: widget.order.id,
                                status: Status.confirm.name,
                              )
                              .then(
                                (response) => [
                                  setState(() {
                                    confirmLoading = false;
                                  }),
                                  GlobalFunction.showCustomSnackbar(
                                    message: response.message,
                                    isSuccess: response.status,
                                  ),
                                  ref
                                      .read(orderServiceProvider.notifier)
                                      .getOrders(
                                        filter: OrderFilterModel(
                                          page: 1,
                                          perPage: 20,
                                          status: ref.read(
                                            selectedOrderStatusProvider,
                                          ),
                                        ),
                                      ),
                                ],
                              );
                        },
                      ),
                ],
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildButton({
    required VoidCallback callback,
    required Color buttonColor,
    required bool isBorder,
    required Color textColor,
    required String buttonText,
  }) {
    return Material(
      borderRadius: BorderRadius.circular(6.dm),
      color: buttonColor,
      child: InkWell(
        borderRadius: BorderRadius.circular(6.dm),
        onTap: callback,
        child: Container(
          padding: EdgeInsets.symmetric(horizontal: 8.w, vertical: 8.h),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(6.dm),
            border:
                isBorder
                    ? Border.all(
                      color: colors(
                        GlobalFunction.navigatorKey.currentContext,
                      ).errorColor!.withOpacity(0.3),
                    )
                    : null,
          ),
          child: Text(
            buttonText,
            style: AppTextStyle(
              context: context,
            ).text12B700.copyWith(color: textColor),
          ),
        ),
      ),
    );
  }
}

enum Status { cancel, confirm }
