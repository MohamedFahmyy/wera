import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/auth/providers/auth_provider.dart';
import 'package:razin_commerce_seller_flutter/features/common/screens/scaffold_with_nav_bar.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/app_logo.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_button.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_text_field.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class Login extends StatefulWidget {
  const Login({super.key});

  @override
  State<Login> createState() => _LoginState();
}

class _LoginState extends State<Login> {
  final contactController = TextEditingController();
  final passController = TextEditingController();
  GlobalKey<FormBuilderState> formKey = GlobalKey<FormBuilderState>();
  // @override
  // void initState() {
  //   init();
  //   super.initState();
  // }

  void init() {
    contactController.text = 'shop@readyecommerce.com';
    passController.text = 'secret';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppStaticColor.white,
      bottomNavigationBar: _buildBottomNavigationBar(context: context),
      body: SafeArea(child: _buildBody()),
    );
  }

  Widget _buildBody() {
    return Padding(
      padding: EdgeInsets.symmetric(horizontal: 16.w),
      child: Consumer(
        builder: (context, ref, _) {
          return FormBuilder(
            key: formKey,
            child: SingleChildScrollView(
              child: Column(
                children: [
                  Gap(24.h),
                  const AppLogo(),
                  Gap(100.h),
                  Text(
                    S.of(context).welcomeBack,
                    style: AppTextStyle(context: context).text24B700,
                  ),
                  Gap(24.h),
                  CustomTextFormField(
                    name: S.of(context).phoneOrEmail,
                    textInputType: TextInputType.text,
                    controller: contactController,
                    textInputAction: TextInputAction.next,
                    validator: FormBuilderValidators.required(
                      errorText: S.of(context).enterPhoneOrEmailAddress,
                    ),
                    hintText: S.of(context).enterPhoneOrEmailAddress,
                  ),
                  Gap(20.h),
                  Consumer(
                    builder: (context, ref, _) {
                      return CustomTextFormField(
                        obscureText: !ref.watch(passwordVisible),
                        name: S.of(context).password,
                        textInputType: TextInputType.text,
                        controller: passController,
                        textInputAction: TextInputAction.done,
                        validator: FormBuilderValidators.compose([
                          FormBuilderValidators.required(
                            errorText: S.of(context).enterYourPassHere,
                          ),
                          FormBuilderValidators.minLength(
                            6,
                            errorText: S.of(context).passwordMustBe,
                          ),
                        ]),
                        hintText: S.of(context).enterPassword,
                        widget: IconButton(
                          onPressed: () {
                            ref.read(passwordVisible.notifier).state =
                                !ref.watch(passwordVisible);
                          },
                          icon: Icon(
                            ref.watch(passwordVisible)
                                ? Icons.visibility
                                : Icons.visibility_off,
                          ),
                        ),
                      );
                    },
                  ),
                  Gap(16.h),
                  Align(
                    alignment: Alignment.topRight,
                    child: GestureDetector(
                      onTap: () {
                        GoRouter.of(
                          GlobalFunction.navigatorKey.currentContext!,
                        ).push(Routes.forgotPassword);
                      },
                      child: Text(
                        S.of(context).forgotPassword,
                        style: AppTextStyle(context: context).text14B400,
                      ),
                    ),
                  ),
                  Gap(24.h),
                  ref.watch(authServiceProvider)
                      ? const Center(child: CircularProgressIndicator())
                      : CustomButton(
                        buttonName: S.of(context).login,
                        onTap: () {
                          if (formKey.currentState!.validate()) {
                            ref
                                .read(authServiceProvider.notifier)
                                .login(
                                  contact: contactController.text.trim(),
                                  password: passController.text,
                                )
                                .then((response) {
                                  ref
                                      .refresh(
                                        selectedTabIndexProvider.notifier,
                                      )
                                      .state;
                                  return response.status
                                      ? navigateToDashboard()
                                      : null;
                                });
                          }
                        },
                      ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  navigateToDashboard() =>
      GoRouter.of(ContextLess.context).push(Routes.dashboard);

  Widget _buildBottomNavigationBar({required BuildContext context}) {
    return SafeArea(
      child: Container(
        margin: EdgeInsets.only(
          bottom: MediaQuery.of(context).viewInsets.bottom,
        ),
        decoration: BoxDecoration(
          border: Border(
            top: BorderSide(
              color:
                  colors(
                    GlobalFunction.navigatorKey.currentContext,
                  ).secondaryColor!,
            ),
          ),
        ),
        height: 62.h,
        child: Center(
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                "${S.of(context).dontHaveAnAccount} ",
                style: AppTextStyle(context: context).text16B400,
              ),
              InkWell(
                onTap: () {
                  GoRouter.of(context).push(Routes.registration);
                },
                child: Text(
                  S.of(context).registerNow,
                  style: AppTextStyle(context: context).text16B400.copyWith(
                    color:
                        colors(
                          GlobalFunction.navigatorKey.currentContext,
                        ).primaryColor,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

final passwordVisible = StateProvider<bool>((ref) => false);
