import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_metadata.dart';
import 'package:razin_commerce_seller_flutter/features/product/providers/product_notifers_provider.dart';
import 'package:razin_commerce_seller_flutter/features/product/screens/add_product_screen.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/custom_drop_down.dart';
import 'package:razin_commerce_seller_flutter/features/product/widgets/multi_selection_drop_down.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';

class ProductTabWidgetTwo extends ConsumerStatefulWidget {
  final ProductMetadata productMetaData;
  final ProductDetails? proiductDetails;
  final bool isUpdate;
  const ProductTabWidgetTwo({
    super.key,
    required this.formKey,
    required this.productMetaData,
    required this.proiductDetails,
    required this.isUpdate,
  });
  final GlobalKey<FormBuilderState> formKey;

  @override
  ConsumerState<ProductTabWidgetTwo> createState() =>
      _ProductTabWidgetTwoState();
}

class _ProductTabWidgetTwoState extends ConsumerState<ProductTabWidgetTwo>
    with AutomaticKeepAliveClientMixin {
  @override
  void initState() {
    WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
      if (widget.isUpdate) {
        ref
            .read(subCategoriesNotifierProvider.notifier)
            .getSubCategories(categoryId: widget.proiductDetails!.category.id);
        for (var subCategory in widget.proiductDetails!.subCategory) {
          selectSubCategories(subCategory: subCategory, ref: ref);
        }
        for (var color in widget.proiductDetails!.color) {
          selectColors(color: color, ref: ref);
        }
        for (var size in widget.proiductDetails!.size) {
          selectSizes(size: size, ref: ref);
        }
        ref.read(generatedSKUCodeProvider.notifier).state =
            widget.proiductDetails?.code.toString();
      } else {
        ref.read(generatedSKUCodeProvider.notifier).state = null;
      }
    });

    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return GestureDetector(
      onTap: () => FocusScope.of(context).unfocus(),
      child: Container(
        margin: EdgeInsets.only(top: 8.h),
        padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
        color: colors(context).containerColor,
        child: SingleChildScrollView(
          controller: scrollController,
          child: FormBuilder(
            key: widget.formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  S.of(context).GeneralInformation,
                  style: AppTextStyle(context: context).text16B400.copyWith(
                    fontSize: 18.sp,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Gap(8.h),
                Divider(
                  thickness: 2,
                  color: AppStaticColor.lightGray.withOpacity(0.3),
                ),
                Gap(8.h),
                CustomDropDown(
                  name: S.of(context).category,
                  title: S.of(context).category,
                  hintText: S.of(context).category,
                  isRequired: true,
                  initialValue: getCategory(
                    widget.proiductDetails?.category,
                    widget.productMetaData.category,
                    ref,
                  ),
                  items:
                      widget.productMetaData.category
                          .map(
                            (e) =>
                                DropdownMenuItem(value: e, child: Text(e.name)),
                          )
                          .toList(),
                  validator: FormBuilderValidators.compose([
                    FormBuilderValidators.required(),
                  ]),
                  onChanged: (category) {
                    ref
                        .read(subCategoriesNotifierProvider.notifier)
                        .getSubCategories(categoryId: category.id);
                    ref.read(selectedSubCategoriesProvider.notifier).state = [];
                  },
                ),
                Gap(8.h),
                ref
                    .watch(subCategoriesNotifierProvider)
                    .when(
                      data:
                          (data) => CustomMultiDropDownSelection(
                            label: S.of(context).SelectSubCategory,
                            selectedItems: ref.watch(
                              selectedSubCategoriesProvider,
                            ),
                            onRemoveItem:
                                (item) => removeSubCategory(
                                  subCategory: item,
                                  ref: ref,
                                ),
                            isValidated: true,
                            onTapDown: (TapDownDetails details) {
                              final tapPosition = details.globalPosition;
                              data.isEmpty
                                  ? null
                                  : showMenu(
                                    context: context,
                                    position: RelativeRect.fromLTRB(
                                      tapPosition.dx,
                                      tapPosition.dy,
                                      MediaQuery.of(context).size.width -
                                          tapPosition.dx,
                                      MediaQuery.of(context).size.height -
                                          tapPosition.dy,
                                    ),
                                    items:
                                        data
                                            .map(
                                              (e) => PopupMenuItem(
                                                value: e,
                                                child: Text(e.name),
                                                onTap: () {
                                                  selectSubCategories(
                                                    subCategory: e,
                                                    ref: ref,
                                                  );
                                                },
                                              ),
                                            )
                                            .toList(),
                                  );
                            },
                          ),
                      error: (error, stackTrace) => Text(error.toString()),
                      loading: () => const CircularProgressIndicator(),
                    ),
                Gap(8.h),
                CustomDropDown(
                  name: S.of(context).brand,
                  title: S.of(context).SelectBrand,
                  hintText: S.of(context).SelectBrand,
                  isRequired: false,
                  initialValue: getBrand(
                    widget.proiductDetails?.brand,
                    widget.productMetaData.brand,
                    ref,
                  ),
                  items:
                      widget.productMetaData.brand
                          .map(
                            (e) =>
                                DropdownMenuItem(value: e, child: Text(e.name)),
                          )
                          .toList(),
                  validator: (v) {
                    return null;
                  },
                ),
                Gap(8.h),
                CustomMultiDropDownSelection(
                  label: S.of(context).SelectColors,
                  selectedItems: ref.watch(selectedColorsProvider),
                  onRemoveItem: (item) => removeColor(color: item, ref: ref),
                  isValidated: ref.watch(isColorsValidatedProvider),
                  onTapDown: (TapDownDetails details) {
                    final tapPosition = details.globalPosition;
                    showMenu(
                      context: context,
                      position: RelativeRect.fromLTRB(
                        tapPosition.dx,
                        tapPosition.dy,
                        MediaQuery.of(context).size.width - tapPosition.dx,
                        MediaQuery.of(context).size.height - tapPosition.dy,
                      ),
                      items:
                          widget.productMetaData.color
                              .map(
                                (e) => PopupMenuItem(
                                  value: e,
                                  child: Text(e.name),
                                  onTap: () {
                                    selectColors(color: e, ref: ref);
                                  },
                                ),
                              )
                              .toList(),
                    );
                  },
                ),
                Gap(8.h),
                CustomDropDown(
                  name: S.of(context).unit,
                  title: S.of(context).SelectUnit,
                  hintText: S.of(context).pcs,
                  isRequired: false,
                  initialValue: getUnit(
                    widget.proiductDetails?.unit,
                    widget.productMetaData.unit,
                    ref,
                  ),
                  items:
                      widget.productMetaData.unit
                          .map(
                            (e) =>
                                DropdownMenuItem(value: e, child: Text(e.name)),
                          )
                          .toList(),
                  validator: (v) {
                    return null;
                  },
                ),
                Gap(8.h),
                CustomMultiDropDownSelection(
                  label: S.of(context).SelectSize,
                  selectedItems: ref.watch(selectedSizesProvider),
                  onRemoveItem: (item) => removeSize(size: item, ref: ref),
                  isValidated: true,
                  onTapDown: (TapDownDetails details) {
                    final tapPosition = details.globalPosition;
                    showMenu(
                      context: context,
                      position: RelativeRect.fromLTRB(
                        tapPosition.dx,
                        tapPosition.dy,
                        MediaQuery.of(context).size.width - tapPosition.dx,
                        MediaQuery.of(context).size.height - tapPosition.dy,
                      ),
                      items:
                          widget.productMetaData.size
                              .map(
                                (e) => PopupMenuItem(
                                  value: e,
                                  child: Text(e.name),
                                  onTap: () {
                                    selectSizes(size: e, ref: ref);
                                  },
                                ),
                              )
                              .toList(),
                    );
                  },
                ),
                Gap(8.h),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Wrap(
                          children: [
                            Text(
                              S.of(context).ProductSKU,
                              style: AppTextStyle(context: context).text14B700
                                  .copyWith(fontWeight: FontWeight.w500),
                            ),
                            const Visibility(
                              visible: true,
                              child: Icon(
                                Icons.star,
                                size: 10,
                                color: Colors.red,
                              ),
                            ),
                          ],
                        ),
                        ref.watch(generatedSKUCodeProvider) != null
                            ? Row(
                              children: [
                                Text(
                                  ref
                                      .watch(generatedSKUCodeProvider.notifier)
                                      .state!,
                                ),
                                Visibility(
                                  visible: !widget.isUpdate,
                                  child: IconButton(
                                    onPressed: () => generateSKUCode(ref: ref),
                                    icon: const Icon(Icons.refresh),
                                  ),
                                ),
                              ],
                            )
                            : GestureDetector(
                              onTap: () => generateSKUCode(ref: ref),
                              child: Text(
                                S.of(context).GenerateCode,
                                style: AppTextStyle(
                                  context: context,
                                ).text12B700.copyWith(
                                  fontSize: 10.sp,
                                  fontWeight: FontWeight.w500,
                                  color: AppStaticColor.blue,
                                ),
                              ),
                            ),
                      ],
                    ),
                    Align(
                      alignment: Alignment.topRight,
                      child: Padding(
                        padding: EdgeInsets.only(top: 8.h),
                        child: Visibility(
                          visible: !ref.watch(productSKUValidatedProvider),
                          child: Text(
                            S.of(context).thisfieldisrequired,
                            style: AppTextStyle(context: context).text14B400
                                .copyWith(color: colors(context).errorColor),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  bool get wantKeepAlive => true;
}

void selectSubCategories({
  required SubCategory subCategory,
  required WidgetRef ref,
}) {
  final selectedSubCategories = ref.read(
    selectedSubCategoriesProvider.notifier,
  );
  final currentList = selectedSubCategories.state;
  if (!currentList.contains(subCategory)) {
    selectedSubCategories.state = [...currentList, subCategory];
  }
}

void removeSubCategory({
  required SubCategory subCategory,
  required WidgetRef ref,
}) {
  final selectedSubCategories = ref.read(
    selectedSubCategoriesProvider.notifier,
  );
  final currentList = selectedSubCategories.state;
  if (currentList.contains(subCategory)) {
    selectedSubCategories.state =
        currentList.where((item) => item != subCategory).toList();
  }
}

void selectColors({required Color color, required WidgetRef ref}) {
  final selectedColors = ref.read(selectedColorsProvider.notifier);
  final currentList = selectedColors.state;
  if (!currentList.contains(color)) {
    selectedColors.state = [...currentList, color];
  }
}

void removeColor({required Color color, required WidgetRef ref}) {
  final selectedColors = ref.read(selectedColorsProvider.notifier);
  final currentList = selectedColors.state;
  if (currentList.contains(color)) {
    selectedColors.state = currentList.where((item) => item != color).toList();
  }
}

void selectSizes({required Size size, required WidgetRef ref}) {
  final selectedSizes = ref.read(selectedSizesProvider.notifier);
  final currentList = selectedSizes.state;
  if (!currentList.contains(size)) {
    selectedSizes.state = [...currentList, size];
  }
}

void removeSize({required Size size, required WidgetRef ref}) {
  final selectedSizes = ref.read(selectedSizesProvider.notifier);
  final currentList = selectedSizes.state;
  if (currentList.contains(size)) {
    selectedSizes.state = currentList.where((item) => item != size).toList();
  }
}

Category? getCategory(
  Category? selectedCategory,
  List<Category> categories,
  WidgetRef ref,
) {
  for (Category category in categories) {
    if (category.id == selectedCategory?.id) {
      return category;
    }
  }
  return null;
}

Brand? getBrand(Brand? selectedBrand, List<Brand> brands, WidgetRef ref) {
  for (Brand brand in brands) {
    if (brand.id == selectedBrand?.id) {
      return brand;
    }
  }
  return null;
}

Unit? getUnit(Unit? selectedUnit, List<Unit> units, WidgetRef ref) {
  for (Unit unit in units) {
    if (unit.id == selectedUnit?.id) {
      return unit;
    }
  }
  return null;
}

void generateSKUCode({required WidgetRef ref}) {
  final Random random = Random();

  final code = List.generate(6, (_) => random.nextInt(10)).join();

  ref.read(generatedSKUCodeProvider.notifier).state = code;
}

final selectedSubCategoriesProvider = StateProvider<List<SubCategory>>(
  (ref) => [],
);

final selectedColorsProvider = StateProvider<List<Color>>((ref) => []);

final selectedSizesProvider = StateProvider<List<Size>>((ref) => []);

final generatedSKUCodeProvider = StateProvider<String?>((ref) => null);
