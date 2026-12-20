import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/auth/providers/auth_provider.dart';
import 'package:razin_commerce_seller_flutter/features/auth/screens/shop_details_widget.dart';
import 'package:razin_commerce_seller_flutter/features/auth/screens/shop_owner_widget.dart';
import 'package:razin_commerce_seller_flutter/features/auth/widgets/otp_bottom_sheet.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_button.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class Registration extends ConsumerStatefulWidget {
  const Registration({super.key});

  @override
  ConsumerState<Registration> createState() => _RegistrationState();
}

class _RegistrationState extends ConsumerState<Registration>
    with SingleTickerProviderStateMixin {
  late TabController tabController;
  @override
  void initState() {
    super.initState();
    tabController = TabController(length: 2, vsync: this);
    tabController.addListener(() {
      _handleTabSelection();
    });
  }

  void _handleTabSelection() {
    ref.read(activeTabIndex.notifier).state = tabController.index + 1;
  }

  @override
  void dispose() {
    tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      resizeToAvoidBottomInset: true,
      bottomNavigationBar: SafeArea(child: _buildBottomNavigationBar()),
      appBar: AppBar(
        title: Text(S.of(context).registration),
        automaticallyImplyLeading: true,
        actions: [
          Padding(
            padding: EdgeInsets.only(right: 16.w),
            child: Text(
              '${ref.watch(activeTabIndex)}/2',
              style: AppTextStyle( 
                context: context,
              ).text16B400.copyWith(fontWeight: FontWeight.w500),
            ),
          ),
        ],
      ),
      body: TabBarView(
        controller: tabController,
        physics:
            !ref.watch(isEmailVerified)
                ? const NeverScrollableScrollPhysics()
                : null,
        children: [
          //Container(),
          const ShopOwnerWidget(),
          ShopDetailsWidget(),
        ],
      ),
    );
  }

  Widget _buildBottomNavigationBar() {
    return Container(
      // width: double.infinity,
      margin: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),

      color: colors(GlobalFunction.navigatorKey.currentContext).light,
      padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
      child: AbsorbPointer(
        absorbing: !ref.watch(isAcceptTermsAndConditions),
        child: CustomButton(
          color:
              !ref.watch(isAcceptTermsAndConditions)
                  ? ColorTween(
                    begin: colors(context).primaryColor,
                    end: colors(context).light,
                  ).lerp(0.5)!
                  : colors(context).primaryColor,
          buttonName:
              ref.watch(activeTabIndex) == 1 ? S.of(context).ProccedNext : S.of(context).submit,
          onTap:
              () =>
                  ref.read(activeTabIndex) == 1
                      ? executeShopOwnerForm()
                      : executeShopDetailsForm(),
        ),
      ),
    );
  }

  void executeShopOwnerForm() async {
    if (ref.watch(shopOwnerFormKey).currentState!.validate()) {
      if (ref.read(selectedProfileImage) != null) {
        var data = await ref
            .read(authServiceProvider.notifier)
            .checkPhoneAndEmail(
              email: ref.read(emailController).text,
              phone: ref.read(phoneController).text,
            );
        if (data.status == false) return;
        ref
            .read(authServiceProvider.notifier)
            .sendOTP(
              email: ref.read(emailController).text.trim(),
              isForgotPassword: false,
            )
            .then((response) {
              if (response.status == true) {
                final String otp = response.data['data']['otp'].toString();
                showModalBottomSheet(
                  isDismissible: false,
                  isScrollControlled: true,
                  enableDrag: false,
                  context: GlobalFunction.navigatorKey.currentContext!,
                  builder:
                      (_) => ConfirmOTPBottomSheet(
                        tabController: tabController,
                        otp: otp,
                      ),
                );
              }
            });
      } else {
        GlobalFunction.showCustomSnackbar(
          message: 'Profile image is required',
          isSuccess: false,
        );
      }
    }
  }

  void executeShopDetailsForm() {
    if (ref.watch(shopDetailsFormKey).currentState!.validate()) {
      if (ref.read(selectedShopLogo) == null) {
        GlobalFunction.showCustomSnackbar(
          message: 'Shop logo is required',
          isSuccess: false,
        );
      } else if (ref.read(selectedShopBanner) == null) {
        GlobalFunction.showCustomSnackbar(
          message: 'Shop banner is required',
          isSuccess: false,
        );
      } else {
        GoRouter.of(context).push(Routes.createPassword, extra: null);
      }
    }
  }
}

final activeTabIndex = StateProvider<int>((ref) => 1);
final isEmailVerified = StateProvider<bool>((ref) => false);
