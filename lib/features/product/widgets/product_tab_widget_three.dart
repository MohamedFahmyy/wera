// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:dotted_border/dotted_border.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:image_picker/image_picker.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/product_details.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/update_thumbnail.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/context_less_navigation.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class ProductTabWidgetThree extends ConsumerStatefulWidget {
  final ProductDetails? productDetails;
  final bool isUpdate;
  const ProductTabWidgetThree({
    super.key,
    required this.productDetails,
    required this.isUpdate,
  });

  @override
  ConsumerState<ProductTabWidgetThree> createState() =>
      _ProductTabWidgetThreeState();
}

class _ProductTabWidgetThreeState extends ConsumerState<ProductTabWidgetThree> {
  @override
  void initState() {
    if (widget.isUpdate) {
      WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
        ref.read(uploadedThumbnailImageProvider.notifier).state =
            widget.productDetails?.thumbnail;
        addAllUploadedThumbnails(
          additionalThumbnails: widget.productDetails!.additionalThumbnails,
        );
      });
    } else {
      WidgetsBinding.instance.addPostFrameCallback((timeStamp) {
        ref.read(uploadedThumbnailImageProvider.notifier).state = null;
        ref.read(uploadedThumbnailsImageProvider.notifier).state = [];
        ref.read(pickedThumbnailsImageProvider1.notifier).state = [];
        ref.read(pickedThumbnailImageProvider.notifier).state = null;
      });
    }

    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    final pickedThumbnailsImage = ref.watch(pickedThumbnailsImageProvider1);
    final uploadedThumbnailsImage = ref.watch(uploadedThumbnailsImageProvider);
    return Container(
      margin: EdgeInsets.only(top: 8.h),
      padding: EdgeInsets.symmetric(horizontal: 16.w, vertical: 16.h),
      color: colors(context).containerColor,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                S.of(context).Thumbnailimage,
                style: AppTextStyle(
                  context: context,
                ).text14B700.copyWith(fontWeight: FontWeight.w500),
              ),
              Gap(4.w),
              const Icon(Icons.star, size: 10, color: Colors.red),
            ],
          ),
          Gap(8.h),
          if (widget.isUpdate) ...[
            if (ref.watch(pickedThumbnailImageProvider) == null &&
                ref.watch(uploadedThumbnailImageProvider) == null) ...[
              _buildUploadThumbnailImageWidget(context, () {
                GlobalFunction.pickImageFromGallery().then((value) {
                  if (value != null) {
                    ref.read(pickedThumbnailImageProvider.notifier).state =
                        value;
                  }
                });
              }),
            ] else if (ref.watch(uploadedThumbnailImageProvider) != null ||
                ref.watch(pickedThumbnailImageProvider) != null) ...[
              _buildThumbnailImageWidget(
                xFile: ref.watch(pickedThumbnailImageProvider),
                imageUrl: ref.watch(uploadedThumbnailImageProvider),
                onTap: () {
                  if (ref.read(pickedThumbnailImageProvider) != null) {
                    ref.refresh(pickedThumbnailImageProvider.notifier).state;
                  } else {
                    ref.refresh(uploadedThumbnailImageProvider.notifier).state;
                  }
                },
              ),
            ] else
              _buildUploadThumbnailImageWidget(context, () {
                GlobalFunction.pickImageFromGallery().then((value) {
                  if (value != null) {
                    ref.read(pickedThumbnailImageProvider.notifier).state =
                        value;
                  }
                });
              }),
          ] else ...[
            if (ref.watch(pickedThumbnailImageProvider) != null) ...[
              _buildThumbnailImageWidget(
                xFile: ref.watch(pickedThumbnailImageProvider),
                onTap: () => ref.refresh(pickedThumbnailImageProvider),
              ),
            ] else
              _buildUploadThumbnailImageWidget(context, () {
                GlobalFunction.pickImageFromGallery().then((value) {
                  if (value != null) {
                    ref.read(pickedThumbnailImageProvider.notifier).state =
                        value;
                  }
                });
              }),
          ],
          Gap(8.h),
          Divider(
            thickness: 2,
            color: AppStaticColor.lightGray.withOpacity(0.3),
          ),
          Row(
            children: [
              Text(
                S.of(context).AdditionalThumbnail,
                style: AppTextStyle(
                  context: context,
                ).text14B700.copyWith(fontWeight: FontWeight.w500),
              ),
              Gap(4.w),
              const Icon(Icons.star, size: 10, color: Colors.red),
            ],
          ),
          Gap(8.h),
          if (widget.isUpdate) ...[
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child:
                  uploadedThumbnailsImage.isEmpty
                      ? _buildUploadThumbnailImageWidget(context, () {
                        GlobalFunction.pickImageFromGallery().then((value) {
                          if (value != null) {
                            final UpdateThumbnail updateThumbnail =
                                UpdateThumbnail(
                                  id: null,
                                  url: null,
                                  file: value,
                                );
                            ref
                                .read(uploadedThumbnailsImageProvider.notifier)
                                .update(
                                  ((state) => [...state, updateThumbnail]),
                                );
                          }
                        });
                      })
                      : Row(
                        children: List.generate(
                          uploadedThumbnailsImage.length + 1,
                          (index) {
                            if (index == uploadedThumbnailsImage.length) {
                              return _buildUploadThumbnailImageWidget(
                                context,
                                () {
                                  GlobalFunction.pickImageFromGallery().then((
                                    value,
                                  ) {
                                    if (value != null) {
                                      final UpdateThumbnail updateThumbnail =
                                          UpdateThumbnail(
                                            id: null,
                                            url: null,
                                            file: value,
                                          );
                                      ref
                                          .read(
                                            uploadedThumbnailsImageProvider
                                                .notifier,
                                          )
                                          .update(
                                            ((state) => [
                                              ...state,
                                              updateThumbnail,
                                            ]),
                                          );
                                    }
                                  });
                                },
                              );
                            }
                            return _buildThumbnailImageWidget(
                              xFile: uploadedThumbnailsImage[index].file,
                              imageUrl: uploadedThumbnailsImage[index].url,
                              onTap: () {
                                if (uploadedThumbnailsImage[index].url !=
                                    null) {
                                  ref
                                      .read(
                                        uploadedThumbnailsImageProvider
                                            .notifier,
                                      )
                                      .update(
                                        ((state) => [
                                          ...state..removeAt(index),
                                        ]),
                                      );
                                } else {
                                  ref
                                      .read(
                                        uploadedThumbnailsImageProvider
                                            .notifier,
                                      )
                                      .update(
                                        ((state) => [
                                          ...state..removeAt(index),
                                        ]),
                                      );
                                }
                              },
                            );
                          },
                        ),
                      ),
            ),
          ] else
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child:
                  pickedThumbnailsImage.isEmpty
                      ? _buildUploadThumbnailImageWidget(context, () {
                        GlobalFunction.pickImageFromGallery().then((value) {
                          if (value != null) {
                            ref
                                .read(pickedThumbnailsImageProvider1.notifier)
                                .update(((state) => [...state, value]));
                          }
                        });
                      })
                      : Row(
                        children: List.generate(
                          pickedThumbnailsImage.length + 1,
                          (index) {
                            if (index == pickedThumbnailsImage.length) {
                              return _buildUploadThumbnailImageWidget(
                                context,
                                () {
                                  GlobalFunction.pickImageFromGallery().then((
                                    value,
                                  ) {
                                    if (value != null) {
                                      ref
                                          .read(
                                            pickedThumbnailsImageProvider1
                                                .notifier,
                                          )
                                          .update(
                                            ((state) => [...state, value]),
                                          );
                                    }
                                  });
                                },
                              );
                            }
                            return _buildThumbnailImageWidget(
                              xFile: pickedThumbnailsImage[index],
                              onTap: () {
                                ref
                                    .read(
                                      pickedThumbnailsImageProvider1.notifier,
                                    )
                                    .update(
                                      ((state) => [
                                        ...state.sublist(0, index),
                                        ...state.sublist(index + 1),
                                      ]),
                                    );
                              },
                            );
                          },
                        ),
                      ),
            ),
          Gap(8.h),
        ],
      ),
    );
  }

  Widget _buildThumbnailImageWidget({
    XFile? xFile,
    String? imageUrl,
    VoidCallback? onTap,
  }) {
    return Stack(
      children: [
        Container(
          margin: EdgeInsets.only(right: 16.w),
          height: 100.h,
          width: 100.w,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12.r),
            border: Border.all(
              color: colors(
                ContextLess.context,
              ).hintTextColor!.withOpacity(0.3),
            ),
            image:
                xFile != null
                    ? DecorationImage(
                      image: FileImage(File(xFile.path)),
                      fit: BoxFit.cover,
                    )
                    : DecorationImage(
                      image: CachedNetworkImageProvider(imageUrl ?? ''),
                      fit: BoxFit.fill,
                    ),
          ),
        ),
        Positioned(
          top: 5.h,
          right: 20.w,
          child: GestureDetector(
            onTap: onTap,
            child: Icon(
              Icons.close,
              color: colors(ContextLess.context).errorColor,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildUploadThumbnailImageWidget(
    BuildContext context,
    VoidCallback onTap,
  ) {
    return GestureDetector(
      onTap: onTap,
      child: DottedBorder(
        borderType: BorderType.RRect,
        radius: Radius.circular(12.r),
        // Adjust padding as needed
        color: colors(context).primaryColor!,
        strokeWidth: 1.5, // Adjust the thickness of the dots
        dashPattern: const [8, 8], // Adjust the length and spacing of dots
        child: Container(
          height: 95.h,
          width: 95.w,
          decoration: BoxDecoration(borderRadius: BorderRadius.circular(12.r)),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              SvgPicture.asset(
                Assets.svg.gallery,
                colorFilter: ColorFilter.mode(
                  colors(context).hintTextColor!.withOpacity(0.3),
                  BlendMode.srcIn,
                ),
              ),
              Gap(4.h),
              Text(
                'Upload Image',
                style: AppTextStyle(
                  context: context,
                ).text12B700.copyWith(fontWeight: FontWeight.w500),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void addAllUploadedThumbnails({
    required List<AdditionalThumbnail> additionalThumbnails,
  }) {
    for (var thumbnail in additionalThumbnails) {
      UpdateThumbnail updateThumbnail = UpdateThumbnail(
        id: thumbnail.id,
        url: thumbnail.thumbnail,
        file: null,
      );
      ref
          .read(uploadedThumbnailsImageProvider.notifier)
          .update(((state) => [...state, updateThumbnail]));
    }
  }

  void addThumbnailImage({required XFile image}) {
    UpdateThumbnail updateThumbnail = UpdateThumbnail(
      id: null,
      url: null,
      file: image,
    );
    ref
        .read(uploadedThumbnailsImageProvider.notifier)
        .update(((state) => [...state, updateThumbnail]));
  }
}

final pickedThumbnailImageProvider = StateProvider<XFile?>((ref) => null);

final pickedThumbnailsImageProvider1 = StateProvider<List<XFile>>((ref) => []);

final uploadedThumbnailImageProvider = StateProvider<String?>((ref) => null);

final uploadedThumbnailsImageProvider = StateProvider<List<UpdateThumbnail>>(
  (ref) => [],
);
