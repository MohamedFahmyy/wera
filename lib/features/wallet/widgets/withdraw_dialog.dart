import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_button.dart';
import 'package:razin_commerce_seller_flutter/features/dashboard/screens/dashboard.dart';
import 'package:razin_commerce_seller_flutter/features/wallet/models/wallet_details.dart';
import 'package:razin_commerce_seller_flutter/features/wallet/providers/wallet_provider.dart';
import 'package:razin_commerce_seller_flutter/features/wallet/providers/withdraw_provider.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';

class WithdrawDialog extends StatefulWidget {
  final WalletDetails walletDetails;
  const WithdrawDialog({super.key, required this.walletDetails});

  @override
  State<WithdrawDialog> createState() => _WithdrawDialogState();
}

class _WithdrawDialogState extends State<WithdrawDialog> {
  late TextEditingController amountController;
  final _formKey = GlobalKey<FormBuilderState>();

  @override
  void initState() {
    amountController = TextEditingController();
    super.initState();
  }

  @override
  void dispose() {
    _formKey.currentState?.dispose();
    amountController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Dialog(
      insetPadding: EdgeInsets.symmetric(horizontal: 16.w),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16.dm)),
      backgroundColor: colors(context).light,
      child: Stack(
        children: [
          Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16.dm),
              color: colors(context).light,
            ),
            width: double.infinity,
            padding: EdgeInsets.all(16.dm),
            child: FormBuilder(
              key: _formKey,
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Gap(16.h),
                    SvgPicture.asset(Assets.svg.withdrawRequest),
                    Gap(16.h),
                    Text(
                      S.of(context).SendaWithdrawalRequest,
                      style: AppTextStyle(
                        context: context,
                      ).text24B700.copyWith(fontSize: 20.sp),
                    ),
                    Gap(4.h),
                    Text(
                      S.of(context).pleaseenterrwithdrawal,
                      textAlign: TextAlign.center,
                      style: AppTextStyle(context: context).text16B400,
                    ),
                    Gap(16.h),
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: 16.w,
                        vertical: 12.h,
                      ),
                      decoration: BoxDecoration(
                        border: Border.all(
                          color: colors(context).secondaryColor!,
                        ),
                        borderRadius: BorderRadius.circular(16.dm),
                      ),
                      child: Row(
                        children: [
                          Flexible(
                            flex: 1,
                            fit: FlexFit.tight,
                            child: _buildCustomColumn(
                              lebel: S.of(context).CurrentBalance,
                              value:
                                  '\$${widget.walletDetails.withdrawableAmount}',
                            ),
                          ),
                          Flexible(
                            flex: 1,
                            fit: FlexFit.tight,
                            child: _buildCustomColumn(
                              lebel: S.of(context).PaymentMethod,
                              value: S.of(context).BankTransfer,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Gap(16.h),
                    Container(
                      width: double.infinity,
                      padding: EdgeInsets.all(16.dm),
                      decoration: BoxDecoration(
                        color: colors(context).secondaryColor,
                        borderRadius: BorderRadius.circular(16.dm),
                      ),
                      child: Column(
                        children: [
                          Text(
                            S.of(context).enterAmountUSD,
                            style: AppTextStyle(context: context).text16B400,
                          ),
                          Gap(8.h),
                          _buildAmuntField(),
                          Gap(4.h),
                          Text(
                            S
                                .of(context)
                                .minimumWithdrawalAmountIs,
                            style: AppTextStyle(
                              context: context,
                            ).text12B700.copyWith(
                              fontWeight: FontWeight.w400,
                              color: AppStaticColor.lightGray,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Gap(32.h),
                    Consumer(
                      builder: (context, ref, _) {
                        return ref.watch(withdrawServiceProvider)
                            ? const Center(child: CircularProgressIndicator())
                            : CustomButton(
                              buttonName: S.of(context).SendRequest,
                              onTap: () async {
                                if (_formKey.currentState!.validate()) {
                                  ref
                                      .read(withdrawServiceProvider.notifier)
                                      .withdrawWallet(
                                        amount: amountController.text.trim(),
                                      )
                                      .then((value) {
                                        ref.watch(
                                          walletDetailsServiceProvider(
                                            ref.read(
                                              selectedFilterOption,
                                            )!['key'],
                                          ),
                                        );
                                        navigatePop();
                                      });
                                }
                              },
                            );
                      },
                    ),
                  ],
                ),
              ),
            ),
          ),
          Positioned(
            right: 5.w,
            top: 5.h,
            child: IconButton(
              icon: const Icon(Icons.close),
              onPressed: () => context.nav.pop(),
            ),
          ),
        ],
      ),
    );
  }

  navigatePop() => context.nav.pop();

  Widget _buildCustomColumn({required String lebel, required String value}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          lebel,
          style: AppTextStyle(
            context: ContextLess.context,
          ).text14B400.copyWith(color: AppStaticColor.gray),
        ),
        Gap(4.h),
        Text(
          value,
          style: AppTextStyle(
            context: ContextLess.context,
          ).text14B400.copyWith(fontWeight: FontWeight.w500),
        ),
      ],
    );
  }

  Widget _buildAmuntField() {
    return FormBuilderTextField(
      autofocus: true,
      name: S.of(context).withdrawal,
      controller: amountController,
      showCursor: true,
      textAlign: TextAlign.center,
      style: AppTextStyle(context: ContextLess.context).text24B700,
      validator: FormBuilderValidators.compose([
        FormBuilderValidators.required(errorText: S.of(context).Amountisrequired),
        FormBuilderValidators.numeric(errorText: S.of(context).Invalidamount),
        FormBuilderValidators.min(
          widget.walletDetails.minWithdrawableAmount,
          errorText:
              '${S.of(context).minimumWithdrawalAmountIs} \$${widget.walletDetails.minWithdrawableAmount}',
        ),
      ]),
      decoration: InputDecoration(
        contentPadding: EdgeInsets.symmetric(vertical: 12.h),
        fillColor: AppStaticColor.white,
        filled: true,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16.dm),
          borderSide: BorderSide(color: AppStaticColor.gray.withOpacity(0.2)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16.dm),
          borderSide: BorderSide(
            color: AppStaticColor.gray.withOpacity(0.2),
            width: 2,
          ),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16.dm),
          borderSide: BorderSide(
            color: AppStaticColor.gray.withOpacity(0.2),
            width: 2,
          ),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16.dm),
          borderSide: BorderSide(
            color: AppStaticColor.red.withOpacity(0.3),
            width: 2,
          ),
        ),
        disabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16.dm),
          borderSide: const BorderSide(color: AppStaticColor.gray),
        ),
      ),
    );
  }
}
