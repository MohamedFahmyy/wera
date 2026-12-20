import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:go_router/go_router.dart';
import 'package:html_editor_enhanced/html_editor.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_button.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_notifers_provider.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/product_tab_widget_one.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/product_tab_widget_three.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/product_tab_widget_two.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class AddProductScreen extends ConsumerStatefulWidget {
  final ProductMetadata productMetaData;
  final ProductDetails? productDetails;
  const AddProductScreen(
    this.productDetails, {
    super.key,
    required this.productMetaData,
  });

  @override
  ConsumerState<AddProductScreen> createState() => _AddProductScreenState();
}

class _AddProductScreenState extends ConsumerState<AddProductScreen>
    with SingleTickerProviderStateMixin {
  late TabController tabController;

  @override
  void initState() {
    super.initState();
    if (widget.productDetails != null) {
      setState(() {
        isUpdate = true;
      });
    }
    tabController = TabController(length: 3, initialIndex: 0, vsync: this);
    tabController.addListener(() {
      setState(() {
        if (tabController.index == 2) {}
      });
    });
  }

  final GlobalKey<FormBuilderState> formKey1 = GlobalKey<FormBuilderState>();
  final GlobalKey<FormBuilderState> formKey2 = GlobalKey<FormBuilderState>();

  final HtmlEditorController htmlController = HtmlEditorController();
  bool isLastTab = false;
  bool isUpdate = false;
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      bottomNavigationBar: _buildBottomWidget(),
      appBar: AppBar(
        title: Text(isUpdate ? S.of(context).UpdateProduct : S.of(context).AddProduct),
        leading: IconButton(
          onPressed: () {
            if (tabController.index == 0) {
              context.nav.pop();
            } else {
              tabController.animateTo(tabController.index - 1);
            }
          },
          icon: const Icon(Icons.arrow_back),
        ),
        actions: [
          Padding(
            padding: EdgeInsets.only(right: 16.w),
            child: Text(
              "${tabController.index + 1}/3",
              style: AppTextStyle(
                context: context,
              ).text12B700.copyWith(color: AppStaticColor.darkGray),
            ),
          ),
        ],
      ),
      body: TabBarView(
        physics: const NeverScrollableScrollPhysics(),
        controller: tabController,
        children: [
          ProductTabWidgetOne(
            formKey: formKey1,
            htmlController: htmlController,
            productDetails: widget.productDetails,
            isUpdate: isUpdate,
          ),
          ProductTabWidgetTwo(
            formKey: formKey2,
            productMetaData: widget.productMetaData,
            proiductDetails: widget.productDetails,
            isUpdate: isUpdate,
          ),
          ProductTabWidgetThree(
            productDetails: widget.productDetails,
            isUpdate: isUpdate,
          ),
        ],
      ),
    );
  }

  Widget _buildBottomWidget() {
    return Consumer(
      builder: (context, ref, _) {
        return Container(
          padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
          color: colors(ContextLess.context).containerColor,
          child:
              ref.watch(addProductNotifierProvider).isLoading ||
                      ref.watch(updateProductNotifierProvider).isLoading
                  ? const Center(child: CircularProgressIndicator())
                  : CustomButton(
                    buttonName:
                        tabController.index == 2
                            ? isUpdate
                                ? S.of(context).UpdateProduct
                                : S.of(context).submit
                            : S.of(context).Next,
                    onTap: () async {
                      if (tabController.index == 0) {
                        // Save form 1
                        formKey1.currentState!.save();
                        // Validate form 1
                        if (!formKey1.currentState!.validate()) {
                          return;
                        }
                        var htmlData = await htmlController.getText();
                        if (htmlData.isEmpty) {
                          ref
                              .read(isDescriptionValidatedProvider.notifier)
                              .state = false;
                          return;
                        } else {
                          ref
                              .read(isDescriptionValidatedProvider.notifier)
                              .state = true;
                        }
                      }

                      if (tabController.index == 1) {
                        // Save form 2
                        formKey2.currentState!.save();

                        if (!formKey2.currentState!.validate()) {
                          return;
                        }
                        // Validate form 2

                        if (ref.read(generatedSKUCodeProvider) == null) {
                          ref.read(productSKUValidatedProvider.notifier).state =
                              false;
                          scrollController.animateTo(
                            scrollController.position.maxScrollExtent,
                            duration: const Duration(milliseconds: 500),
                            curve: Curves.ease,
                          );
                          return;
                        } else {
                          ref.read(productSKUValidatedProvider.notifier).state =
                              true;
                        }
                      }

                      if (tabController.index == 2) {
                        if (isUpdate) {
                          if (ref.read(pickedThumbnailImageProvider) == null &&
                              ref
                                  .read(uploadedThumbnailsImageProvider)
                                  .isEmpty) {
                            GlobalFunction.showCustomSnackbar(
                              message: S.of(context).Pleaseuploadthumbnailimage,
                              isSuccess: false,
                            );
                            return;
                          }
                        } else {
                          if (ref.read(pickedThumbnailImageProvider) == null ||
                              ref
                                  .read(pickedThumbnailsImageProvider1)
                                  .isEmpty) {
                            GlobalFunction.showCustomSnackbar(
                              message: S.of(context).Pleaseuploadthumbnailimage,
                              isSuccess: false,
                            );
                            return;
                          }
                        }
                        if (isUpdate) {
                          // Gather all data and prepare JSON
                          final productData = await _prepareUpdateProductData();

                          ref
                              .read(updateProductNotifierProvider.notifier)
                              .updateProduct(
                                productId: widget.productDetails!.id,
                                data: productData,
                              )
                              .then((value) {
                                if (value.first) {
                                  clearAll();
                                  GlobalFunction.showCustomSnackbar(
                                    message: value.last,
                                    isSuccess: value.first,
                                  );
                                  GoRouter.of(
                                    context,
                                  ).go(Routes.productsScreen);
                                }
                              });
                        } else {
                          // Gather all data and prepare JSON
                          final productData = await _prepareProductData();
                          ref
                              .read(addProductNotifierProvider.notifier)
                              .addProduct(data: productData)
                              .then((value) {
                                if (value.first) {
                                  clearAll();
                                  GlobalFunction.showCustomSnackbar(
                                    message: value.last,
                                    isSuccess: value.first,
                                  );
                                  GoRouter.of(
                                    context,
                                  ).go(Routes.productsScreen);
                                }
                              });
                        }
                      }
                      if (tabController.index != 2) {
                        tabController.animateTo(tabController.index + 1);
                      }
                    },
                  ),
        );
      },
    );
  }

  // Method to gather all data and prepare JSON
  Future<Map<String, dynamic>> _prepareProductData() async {
    final formData1 = formKey1.currentState?.value ?? {};
    final formData2 = formKey2.currentState?.value ?? {};

    final combinedFormData = {...formData1, ...formData2};
    final String htmlData = await htmlController.getText();

    return {
      'name': combinedFormData['product_name'],
      'short_description': combinedFormData['short_description'],
      'description': htmlData,
      'price': combinedFormData['price'],
      'discount_price': combinedFormData['discount_price'],
      'quantity': combinedFormData['quantity'],
      'min_order_quantity': combinedFormData['min_order_quantity'],
      'category': formData2['category']?.id,
      'sub_category':
          ref.read(selectedSubCategoriesProvider).map((e) => e.id).toList(),
      'brand': formData2['brand']?.id,
      'color': ref.read(selectedColorsProvider).map((e) => e.id).toList(),
      'unit': formData2['unit']?.id,
      'size': ref.read(selectedSizesProvider).map((e) => e.id).toList(),
      'code': ref.read(generatedSKUCodeProvider),
      'thumbnail_image': ref.read(pickedThumbnailImageProvider),
      'thumbnails_images': ref.read(pickedThumbnailsImageProvider1),
    };
  }

  Future<Map<String, dynamic>> _prepareUpdateProductData() async {
    final formData1 = formKey1.currentState?.value ?? {};
    final formData2 = formKey2.currentState?.value ?? {};

    final combinedFormData = {...formData1, ...formData2};
    final String htmlData = await htmlController.getText();

    return {
      'name': combinedFormData['product_name'],
      'short_description': combinedFormData['short_description'],
      'description': htmlData,
      'price': combinedFormData['price'],
      'discount_price': combinedFormData['discount_price'],
      'quantity': combinedFormData['quantity'],
      'min_order_quantity': combinedFormData['min_order_quantity'],
      'category': formData2['category']?.id,
      'sub_category':
          ref.read(selectedSubCategoriesProvider).map((e) => e.id).toList(),
      'brand': formData2['brand']?.id,
      'color': ref.read(selectedColorsProvider).map((e) => e.id).toList(),
      'unit': formData2['unit']?.id,
      'size': ref.read(selectedSizesProvider).map((e) => e.id).toList(),
      'code': ref.read(generatedSKUCodeProvider),
      'thumbnail_image': ref.read(pickedThumbnailImageProvider),
      'thumbnails_images': ref.read(uploadedThumbnailsImageProvider),
    };
  }

  void clearAll() {
    htmlController.clear();
    ref.read(selectedSubCategoriesProvider.notifier).state = [];
    ref.read(selectedColorsProvider.notifier).state = [];
    ref.read(selectedSizesProvider.notifier).state = [];
    ref.read(pickedThumbnailImageProvider.notifier).state = null;
    ref.read(pickedThumbnailsImageProvider1.notifier).state = [];
    ref.read(uploadedThumbnailImageProvider.notifier).state = null;
    ref.read(uploadedThumbnailsImageProvider.notifier).state = [];
    ref.read(generatedSKUCodeProvider.notifier).state = null;
    ref.read(isDescriptionValidatedProvider.notifier).state = true;
    ref.read(isColorsValidatedProvider.notifier).state = true;
  }
}

final isDescriptionValidatedProvider = StateProvider<bool>((ref) => true);
final isColorsValidatedProvider = StateProvider<bool>((ref) => true);
final productSKUValidatedProvider = StateProvider<bool>((ref) => true);
final ScrollController scrollController = ScrollController();
