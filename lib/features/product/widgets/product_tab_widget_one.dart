import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:gap/gap.dart';
import 'package:html_editor_enhanced/html_editor.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/screens/add_product_screen.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/custom_text_field_p.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';

class ProductTabWidgetOne extends StatefulWidget {
  final HtmlEditorController htmlController;
  final GlobalKey<FormBuilderState> formKey;
  final ProductDetails? productDetails;
  final bool isUpdate;

  const ProductTabWidgetOne({
    super.key,
    required this.formKey,
    required this.htmlController,
    required this.productDetails,
    required this.isUpdate,
  });

  @override
  State<ProductTabWidgetOne> createState() => ProductTabWidgetOneState();
}

class ProductTabWidgetOneState extends State<ProductTabWidgetOne>
    with AutomaticKeepAliveClientMixin {
  final focusNodes = List.generate(7, (_) => FocusNode());
  bool isDescriptionValid = true;

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return GestureDetector(
      onTap: () => FocusScope.of(context).unfocus(),

      child: Container(
        margin: EdgeInsets.only(top: 8.h),
        child: SingleChildScrollView(
          child: FormBuilder(
            key: widget.formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _productInfoSection(context),
                _priceInfoSection(context),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _productInfoSection(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
      color: colors(context).containerColor,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
           S.of(context).productInfo,
            style: AppTextStyle(
              context: context,
            ).text16B400.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(
            thickness: 2,
            color: AppStaticColor.lightGray.withOpacity(0.3),
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[0],
            title: S.of(context).productName,
            name: S.of(context).product_name,
            isRequired: true,
            initialValue: widget.productDetails?.name,
            textInputType: TextInputType.text,
            textInputAction: TextInputAction.next,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.required(),
            ]),
            hintText: S.of(context).enterproductname,
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[1],
            title: S.of(context).shortDescription,
            name: S.of(context).short_description,
            isRequired: true,
            initialValue: widget.productDetails?.shortDescription,
            textInputType: TextInputType.text,
            textInputAction: TextInputAction.next,
            maxLines: 3,
            minLines: 3,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.required(),
              FormBuilderValidators.maxLength(
                200,
                errorText:
                    S.of(context).Theshortdescription,
              ),
            ]),
            hintText: S.of(context).enterproductdescription,
          ),
          Gap(8.h),
          _buildDescriptionField(),
          Gap(8.h),
        ],
      ),
    );
  }

  Widget _priceInfoSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.only(top: 8.h, bottom: 40.h),
      padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
      color: colors(context).containerColor,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
           S.of(context).PriceInformation,
            style: AppTextStyle(
              context: context,
            ).text16B400.copyWith(fontSize: 18.sp, fontWeight: FontWeight.w600),
          ),
          Gap(8.h),
          Divider(
            thickness: 2,
            color: AppStaticColor.lightGray.withOpacity(0.3),
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[3],
            title: S.of(context).productPrice,
            name: S.of( context).price,
            isRequired: true,
            initialValue: widget.productDetails?.price.toString(),
            textInputType: TextInputType.number,
            textInputAction: TextInputAction.next,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.required(),
              FormBuilderValidators.numeric(),
            ]),
            hintText: '100',
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[4],
            title: S.of(context).DiscountPrice,
            name: S.of(context).discount_price,
            initialValue: widget.productDetails?.discountPrice.toString(),
            textInputType: TextInputType.number,
            textInputAction: TextInputAction.next,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.numeric(),
            ]),
            hintText: '100',
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[5],
            title: S.of(context).CurrentStockQuantity,
            name: S.of(context).quantity,
            isRequired: true,
            initialValue: widget.productDetails?.quantity.toString(),
            textInputType: TextInputType.number,
            textInputAction: TextInputAction.next,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.numeric(),
              FormBuilderValidators.required(),
            ]),
            hintText: '100',
          ),
          Gap(8.h),
          CustomTextFormFieldP(
            focusNode: focusNodes[6],
            title: S.of(context).MinimumOrderQuantity,
            name: S.of(context).min_order_quantity,
            initialValue: widget.productDetails?.minOrderQuantity.toString(),
            textInputType: TextInputType.number,
            textInputAction: TextInputAction.next,
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.numeric(),
            ]),
            hintText: '100',
          ),
          Gap(8.h),
        ],
      ),
    );
  }

  Widget _buildDescriptionField() {
    return Consumer(
      builder: (context, ref, _) {
        bool isDescriptionValidated = ref.watch(isDescriptionValidatedProvider);
        return SizedBox(
          height: 300.h, // Total height of the description field area.
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Description Label Row
              Row(
                children: [
                  Text(
                    S.of(context).description,
                    style: AppTextStyle(
                      context: ContextLess.context,
                    ).text14B700.copyWith(fontWeight: FontWeight.w500),
                  ),
                  const Visibility(
                    child: Icon(Icons.star, size: 10, color: Colors.red),
                  ),
                ],
              ),
              Gap(8.h),

              // HtmlEditor Box
              Expanded(
                child: SizedBox(
                  height: 200.h, // This limits the editor's height.
                  child: NotificationListener<ScrollNotification>(
                    onNotification: (notification) {
                      return true;
                    },
                    child: SingleChildScrollView(
                      child: HtmlEditor(
                        htmlToolbarOptions: HtmlToolbarOptions(
                          buttonColor: colors(context).textColor,
                          dropdownIconColor: colors(context).textColor,
                          dropdownFocusColor: colors(context).textColor,
                          buttonFillColor: colors(context).textColor,
                          buttonFocusColor: colors(context).textColor,
                          buttonHoverColor: colors(context).textColor,
                          buttonBorderColor: colors(
                            context,
                          ).dark?.withOpacity(0.4),
                          buttonSplashColor: colors(context).textColor,
                          buttonSelectedColor: colors(context).containerColor,
                          buttonHighlightColor: colors(context).textColor,
                          dropdownBackgroundColor:
                              colors(context).containerColor,
                          buttonSelectedBorderColor: colors(context).textColor,
                          textStyle: AppTextStyle(context: context).text14B400,
                          toolbarType: ToolbarType.nativeScrollable,
                          renderBorder: true,
                          gridViewHorizontalSpacing: 0,
                          gridViewVerticalSpacing: 0,
                        ),
                        htmlEditorOptions: HtmlEditorOptions(
                          shouldEnsureVisible: false,
                          initialText: widget.productDetails?.description ?? '',
                          hint: S.of(context).Writeadescription,
                        ),
                        controller: widget.htmlController,
                        callbacks: Callbacks(
                          onScroll: () {},
                          onFocus: () => debugPrint("Focused"),
                        ),
                        otherOptions: OtherOptions(
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(8.dm),
                            border: Border.all(
                              color:
                                  isDescriptionValidated
                                      ? colors(
                                        context,
                                      ).hintTextColor!.withOpacity(0.3)
                                      : colors(context).errorColor!,
                              width: 2,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ),

              // Error message if not validated
              if (!isDescriptionValidated) ...[
                Gap(8.h),
                Text(
                  'Description is required',
                  style: AppTextStyle(
                    context: context,
                  ).text14B400.copyWith(color: colors(context).errorColor),
                ),
              ],
            ],
          ),
        );
      },
    );
  }

  @override
  bool get wantKeepAlive => true;
}
