import 'dart:io';

import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:gap/gap.dart';
import 'package:image_picker/image_picker.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/auth/widgets/image_picker_button.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_text_field.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

import '../auth_service/marketzone_controller.dart';
import '../models/market_zone_model.dart';

class ShopOwnerWidget extends StatelessWidget {
  const ShopOwnerWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(body: _buildBody());
  }

  Widget _buildBody() {
    return SingleChildScrollView(
      child: Column(
        children: [
          Gap(8.h),
          _buildInfoFormWidget(),
          Gap(8.h),
          _buildProfilePickerWidget(),
          Gap(8.h),
          _buildTermsAndConditionsWidget(),
          Gap(8.h),
        ],
      ),
    );
  }

  Widget _buildInfoFormWidget() {
    return Consumer(
      builder: (context, ref, _) {
        final maseterDataModel =
            ref.watch(commonServiceProvider.notifier).masterModel;
        bool? phoneRequired;
        int? phoneMinLength;
        int? phoneMaxLength;
        if (maseterDataModel != null) {
          phoneRequired = maseterDataModel.data.phoneRequired;
          phoneMinLength = maseterDataModel.data.minPhoneLength;
          phoneMaxLength = maseterDataModel.data.maxPhoneLength;
        }
        return Container(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          color: colors(GlobalFunction.navigatorKey.currentContext).light,
          child: FormBuilder(
            key: ref.read(shopOwnerFormKey),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.start,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Flexible(
                      flex: 1,
                      child: CustomTextFormField(
                        name: S.of(context).firstName,
                        textInputType: TextInputType.text,
                        isRequired: true,
                        controller: ref.watch(firstNameController),
                        textInputAction: TextInputAction.next,
                        validator: FormBuilderValidators.compose([
                          FormBuilderValidators.required(
                            errorText: 'Name is required',
                          ),
                        ]),
                        hintText: S.of(context).enterFirstName,
                      ),
                    ),
                    Gap(16.w),
                    Flexible(
                      flex: 1,
                      child: CustomTextFormField(
                        name: S.of(context).lastName,
                        textInputType: TextInputType.text,
                        isRequired: true,
                        controller: ref.watch(lastNameController),
                        textInputAction: TextInputAction.next,
                        validator: FormBuilderValidators.compose([
                          FormBuilderValidators.required(
                            errorText: S.of(context).lastnameisrequired,
                          ),
                        ]),
                        hintText: S.of(context).enterLastName,
                      ),
                    ),
                  ],
                ),
                Gap(14.h),
                CustomTextFormField(
                  name: S.of(context).phoneNumber,
                  textInputType: TextInputType.phone,
                  isRequired: phoneRequired == true ? true : false,
                  controller: ref.watch(phoneController),
                  textInputAction: TextInputAction.next,
                  validator: FormBuilderValidators.compose([
                    if (phoneRequired == true)
                      FormBuilderValidators.required(
                        errorText: S.of(context).phoneisrequired,
                      ),
                    FormBuilderValidators.minLength(
                      phoneMinLength ?? 6,

                      errorText: 'Minimum phone number must be $phoneMinLength',
                    ),
                    FormBuilderValidators.maxLength(
                      phoneMaxLength ?? 20,
                      errorText: 'Maximum phone number must be $phoneMaxLength',
                    ),
                  ]),
                  hintText: S.of(context).enterPhoneNumber,
                ),
                Gap(20.h),
                CustomTextFormField(
                  name: S.of(context).email,
                  textInputType: TextInputType.text,
                  isRequired: true,
                  controller: ref.watch(emailController),
                  textInputAction: TextInputAction.next,
                  validator: FormBuilderValidators.compose([
                    FormBuilderValidators.required(
                      errorText: S.of(context).emailisrequired,
                    ),
                    FormBuilderValidators.email(errorText: S.of(context).invalidemail),
                  ]),
                  hintText: S.of(context).enterEmail,
                ),
                Gap(20.h),
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: Consumer(
                    builder: (context, ref, _) {
                      print(
                        "selectmarkeyzoneid${ref.watch(selectMarketZoneProvider)}",
                      );
                      final marketZones = ref.watch(
                        marketZoneControllerProvider,
                      );
                      final selectedZone = ref.watch(selectMarketZoneProvider);

                      return marketZones.when(
                        data: (zones) {
                          return _buildCustomDropDown(
                            context: context,
                            name: S.of(context).market_zone,
                            hintText: S.of( context).Select,
                            widget: null,
                            isRequired: true,
                            initialValue: selectedZone,
                            onChanged:
                                (v) =>
                                    ref
                                        .read(selectMarketZoneProvider.notifier)
                                        .state = v as MarketZoneModel?,
                            validator: FormBuilderValidators.compose([
                              FormBuilderValidators.required(
                                errorText: S.of(context).market_zone_required,
                              ),
                            ]),
                            items:
                                zones
                                    .map(
                                      (e) => DropdownMenuItem(
                                        value: e, // full object
                                        child: Text(e.name),
                                      ),
                                    )
                                    .toList(),
                          );

                          // return _buildCustomDropDown(
                          //   context: context,
                          //   name: 'market_zone',
                          //   hintText: 'Select',
                          //   widget: null,
                          //   isRequired: true,
                          //   initialValue: selectedZone?.id,
                          //   onChanged:
                          //       (v) =>
                          //           ref
                          //               .read(selectMarketZoneProvider.notifier)
                          //               .state = v,
                          //   validator: FormBuilderValidators.compose([
                          //     FormBuilderValidators.required(
                          //       errorText: 'Market zone is required',
                          //     ),
                          //   ]),
                          //   items:
                          //       zones
                          //           .map(
                          //             (e) => DropdownMenuItem(
                          //               value: e.id,
                          //               child: Text(e.name),
                          //             ),
                          //           )
                          //           .toList(),
                          // );
                        },
                        loading: () => const CircularProgressIndicator(),
                        error: (err, st) => Text("Error: $err"),
                      );
                    },
                  ),
                ),

                // Padding(
                //   padding: const EdgeInsets.only(right: 8),
                //   child: _buildCustomDropDown(
                //     context: GlobalFunction.navigatorKey.currentContext!,
                //     name: 'Market Zone',
                //     hintText: 'Selec',
                //     widget: null,
                //     isRequired: true,
                //     initialValue: ref.watch(selectMarketZone),
                //     onChanged:
                //         (v) => ref.read(selectMarketZone.notifier).state = v,
                //     validator: FormBuilderValidators.compose([
                //       FormBuilderValidators.required(
                //         errorText: 'Market zone is required',
                //       ),
                //     ]),
                //     items:
                //         [
                //               "In the registration page please Add the ID  able to upload pictures or PDFs",
                //               "Brand",
                //               "Others",
                //             ]
                //             .map(
                //               (e) => DropdownMenuItem(value: e, child: Text(e)),
                //             )
                //             .toList(),
                //   ),
                // ),
                Gap(20.h),
                Row(
                  children: [
                    Flexible(
                      flex: 1,
                      child: _buildCustomDropDown(
                        context: GlobalFunction.navigatorKey.currentContext!,
                        name: S.of(context).gender,
                        hintText: S.of(context).Select,
                        widget: null,
                        isRequired: true,
                        initialValue: ref.watch(selectedGender),
                        onChanged:
                            (v) => ref.read(selectedGender.notifier).state = v,
                        validator: FormBuilderValidators.compose([
                          FormBuilderValidators.required(
                            errorText: S.of(context).genderisrequired,
                          ),
                        ]),
                        items:
                            ["Male", "Female", "Others"]
                                .map(
                                  (e) => DropdownMenuItem(
                                    value: e,
                                    child: Text(e),
                                  ),
                                )
                                .toList(),
                      ),
                    ),
                    Gap(16.w),
                    Flexible(
                      flex: 1,
                      child: GestureDetector(
                        onTap:
                            () => GlobalFunction.pickDate(
                              context: context,
                            ).then(
                              (dateOfBirth) =>
                                  dateOfBirth != null
                                      ? ref.read(dateOfBirthController).text =
                                          dateOfBirth.toString()
                                      : null,
                            ),
                        child: CustomTextFormField(
                          readOnly: true,
                          name: S.of(context).dateOfBirth,
                          textInputType: TextInputType.text,
                          isRequired: true,
                          controller: ref.watch(dateOfBirthController),
                          textInputAction: TextInputAction.next,
                          widget: const Icon(Icons.calendar_month),
                          validator: FormBuilderValidators.compose([
                            FormBuilderValidators.required(
                              errorText: S.of(context).dateisrequired,
                            ),
                          ]),
                          hintText: S.of(context).yyyymmdd,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildProfilePickerWidget() {
    return Consumer(
      builder: (context, ref, _) {
        return Container(
          width: double.infinity,
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          color: colors(GlobalFunction.navigatorKey.currentContext).light,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Align(
                alignment: Alignment.topLeft,
                child: Row(
                  children: [
                    Text(
                      S.of(context).addaProfilePhoto,
                      style: AppTextStyle(context: context).text16B400,
                    ),
                    const Icon(Icons.star, size: 10, color: Colors.red),
                  ],
                ),
              ),
              Gap(16.h),
              ref.watch(selectedProfileImage) != null
                  ? CircleAvatar(
                    radius: 46.r,
                    backgroundImage: FileImage(
                      File(
                        ref.watch(selectedProfileImage.notifier).state!.path,
                      ),
                    ),
                  )
                  : SvgPicture.asset(Assets.svg.avatar),
              Gap(20.h),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Flexible(
                    flex: 1,
                    child: ImagePickerButton(
                      isActive: ref.watch(isGalleryChosen) ?? false,
                      title: S.of(  context).uploadPhoto,
                      icon: Assets.svg.camera,
                      callback:
                          () => GlobalFunction.pickImageFromCamera().then(
                            (xFile) => [
                              ref.read(selectedProfileImage.notifier).state =
                                  xFile,
                              ref.read(isGalleryChosen.notifier).state = true,
                            ],
                          ),
                    ),
                  ),
                  Gap(16.w),
                  Flexible(
                    flex: 1,
                    child: ImagePickerButton(
                      isActive:
                          (ref.watch(isGalleryChosen) != null &&
                              ref.watch(isGalleryChosen.notifier).state ==
                                  false),
                      title: S.of(context).uploadPhoto,
                      icon: Assets.svg.gallery,
                      callback:
                          () => GlobalFunction.pickImageFromGallery().then(
                            (xFile) => [
                              ref.read(selectedProfileImage.notifier).state =
                                  xFile,
                              ref.read(isGalleryChosen.notifier).state = false,
                            ],
                          ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildTermsAndConditionsWidget() {
    return Consumer(
      builder: (context, ref, _) {
        return Container(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 8.h),
          color: colors(GlobalFunction.navigatorKey.currentContext).light,
          child: Row(
            mainAxisAlignment: MainAxisAlignment.start,
            children: [
              Checkbox(
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(5.r),
                ),
                visualDensity: VisualDensity.compact,
                value: ref.watch(isAcceptTermsAndConditions),
                onChanged: (value) {
                  ref.read(isAcceptTermsAndConditions.notifier).state = value!;
                },
              ),
              Gap(5.w),
              Expanded(
                child: RichText(
                  text: TextSpan(
                    children: [
                      TextSpan(
                        text: S.of(context).iacceptandagreetothe,
                        style: AppTextStyle(context: context).text14B400,
                      ),
                      TextSpan(
                        text: S.of(context).TermsConditions,
                        style: AppTextStyle(
                          context: context,
                        ).text14B400.copyWith(
                          color:
                              colors(
                                GlobalFunction.navigatorKey.currentContext,
                              ).primaryColor,
                        ),
                        recognizer: TapGestureRecognizer()..onTap = () {},
                      ),
                      TextSpan(
                        text: S.of(context).and,
                        style: AppTextStyle(context: context).text14B400,
                      ),
                      TextSpan(
                        text: S.of(context).PrivacyPolicy,
                        style: AppTextStyle(
                          context: context,
                        ).text14B400.copyWith(
                          color:
                              colors(
                                GlobalFunction.navigatorKey.currentContext,
                              ).primaryColor,
                        ),
                        recognizer: TapGestureRecognizer()..onTap = () {},
                      ),
                      TextSpan(
                        text:S.of(context).SouqALAsharShops,
                        style: AppTextStyle(context: context).text14B400,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildCustomDropDown({
    required String name,
    required List<DropdownMenuItem<dynamic>> items,
    required String hintText,
    required Widget? widget,
    required bool isRequired,
    required dynamic initialValue,
    required BuildContext context,
    required void Function(dynamic)? onChanged,
    required String? Function(dynamic)? validator,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(name, style: AppTextStyle(context: context).text16B400),
            Visibility(
              visible: isRequired,
              child: const Icon(Icons.star, size: 10, color: Colors.red),
            ),
          ],
        ),
        Gap(12.h),
        FormBuilderDropdown(
          name: name,
          items: items,
          initialValue: initialValue,
          dropdownColor: colors(context).light,
          onChanged: onChanged,
          icon: const Icon(Icons.keyboard_arrow_down),
          style: AppTextStyle(context: context).text16B400,
          decoration: GlobalFunction.inputDecoration(
            hintText: hintText,
            widget: widget,
            context: context,
          ),
          validator: validator,
        ),
      ],
    );
  }
}

final firstNameController = Provider<TextEditingController>((ref) {
  final controller = TextEditingController();

  ref.onDispose(() {
    controller.dispose();
  });
  return controller;
});
final lastNameController = Provider<TextEditingController>((ref) {
  final controller = TextEditingController();

  ref.onDispose(() {
    controller.dispose();
  });
  return controller;
});
final phoneController = Provider<TextEditingController>((ref) {
  final controller = TextEditingController();

  ref.onDispose(() {
    controller.dispose();
  });
  return controller;
});
final emailController = Provider<TextEditingController>((ref) {
  final controller = TextEditingController();

  ref.onDispose(() {
    controller.dispose();
  });
  return controller;
});
final dateOfBirthController = Provider<TextEditingController>((ref) {
  final controller = TextEditingController();

  ref.onDispose(() {
    controller.dispose();
  });
  return controller;
});

final selectedProfileImage = StateProvider<XFile?>((ref) => null);
final selectedGender = StateProvider<String?>((ref) => null);
final selectMarketZone = StateProvider<String?>((ref) => null);
final isGalleryChosen = StateProvider<bool?>((ref) => null);
final isAcceptTermsAndConditions = StateProvider<bool>((ref) => false);
final shopOwnerFormKey = Provider<GlobalKey<FormBuilderState>>(
  (ref) => GlobalKey<FormBuilderState>(),
);
