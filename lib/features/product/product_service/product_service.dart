import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/features/product/models/update_thumbnail.dart';
import 'package:razin_commerce_seller_flutter/utils/api_client.dart';

abstract class ProductServiceBase {
  Future<Response> getProductsMetaData();
  Future<Response> getSubCategories({required int categoryId});
  Future<Response> addProduct({required Map<String, dynamic> data});
  Future<Response> getProducts({required int? page, required int? limit});
  Future<Response> getProductDetails({required int productId});
  Future<Response> updateProduct({
    required int productId,
    required Map<String, dynamic> data,
  });
  Future<Response> toggleActiveStatus({required int productId});
}

class ProductService implements ProductServiceBase {
  ProductService({required this.ref});
  final Ref ref;

  @override
  Future<Response> getProductsMetaData() async {
    final response = await ref
        .read(apiClientProvider)
        .get(AppConstants.productMetaData);
    return response;
  }

  @override
  Future<Response> getSubCategories({required int categoryId}) async {
    final response = ref
        .read(apiClientProvider)
        .get(AppConstants.subCategories, query: {'category_id': categoryId});
    return response;
  }

  @override
  Future<Response> addProduct({required Map<String, dynamic> data}) async {
    // Create a form data with the given data
    FormData formData = await createFormData(data: data);

    // Send the request
    return ref
        .read(apiClientProvider)
        .post(AppConstants.addProduct, data: formData);
  }

  @override
  Future<Response> getProducts({
    required int? page,
    required int? limit,
  }) async {
    final response = await ref
        .read(apiClientProvider)
        .get(
          AppConstants.getProducts,
          query: {'page': page, 'per_page': limit},
        );
    return response;
  }

  @override
  Future<Response> getProductDetails({required int productId}) async {
    return await ref
        .read(apiClientProvider)
        .get("${AppConstants.getProductDetails}/$productId/show");
  }

  @override
  Future<Response> updateProduct({
    required int productId,
    required Map<String, dynamic> data,
  }) async {
    final response = await ref
        .read(apiClientProvider)
        .post(
          '${AppConstants.updateProduct}/$productId/update',
          data: await createFormDataForUpdate(data: data),
        );
    return response;
  }

  @override
  Future<Response> toggleActiveStatus({required int productId}) async {
    final response = await ref
        .read(apiClientProvider)
        .post('${AppConstants.toggleActiveStatus}/$productId');
    return response;
  }
}

/// Creates a FormData from the given data
Future<FormData> createFormData({required Map<String, dynamic> data}) async {
  // Create the thumbnail file
  XFile? thumbnail = data['thumbnail_image'];
  MultipartFile? thumbnailFile =
      thumbnail != null
          ? await convertFileToMultipart(file: File(thumbnail.path))
          : null;

  // Create the thumbnails files
  List<XFile> thumbnails = data['thumbnails_images'] as List<XFile>;

  // List<XFile> thumbnails = [];
  // for (var image in images) {
  //   if (image.file != null) {
  //     thumbnails.add(image.file!);
  //   }
  // }

  List<MultipartFile?> multipartFiles = await convertFilesToMultipart(
    files: thumbnails,
    name: 'thumbnails_images.jpg',
  );

  // List<UpdateThumbnail> previusThumbnails = [];
  // for (var image in images) {
  //   if (image.url != null) {
  //     previusThumbnails.add(image);
  //   }
  // }

  // Create the form data
  FormData formData = FormData.fromMap({
    'thumbnail': thumbnailFile,
    ...data
      ..remove('thumbnail_image')
      ..remove('thumbnails_images'),
  });

  // Handle sub_category fields with indexed keys
  if (data['sub_category'] is List) {
    List<dynamic> subCategories = data['sub_category'];
    for (int i = 0; i < subCategories.length; i++) {
      formData.fields.add(
        MapEntry('sub_category[$i]', subCategories[i].toString()),
      );
    }
  }
  formData.fields.removeWhere((e) => e.key == 'sub_category');

  // Handle color fields with indexed keys
  if (data['color'] is List) {
    List<dynamic> colors = data['color'];
    for (int i = 0; i < colors.length; i++) {
      formData.fields.add(MapEntry('color[$i][id]', colors[i].toString()));
    }
  }
  formData.fields.removeWhere((e) => e.key == 'color');

  // Handle size fields with indexed keys
  if (data['size'] is List) {
    List<dynamic> sizes = data['size'];
    for (int i = 0; i < sizes.length; i++) {
      formData.fields.add(MapEntry('size[$i]', sizes[i].toString()));
    }
  }
  formData.fields.removeWhere((e) => e.key == 'size');

  // Add the thumbnails files to the form data
  for (int i = 0; i < multipartFiles.length; i++) {
    formData.files.addAll([
      MapEntry('additionThumbnail[$i]', multipartFiles[i]!),
    ]);
  }

  return formData;
}

Future<FormData> createFormDataForUpdate({
  required Map<String, dynamic> data,
}) async {
  // Create the thumbnail file
  XFile? thumbnail = data['thumbnail_image'];
  MultipartFile? thumbnailFile =
      thumbnail != null
          ? await convertFileToMultipart(file: File(thumbnail.path))
          : null;

  // Create the thumbnails files
  List<UpdateThumbnail> images =
      data['thumbnails_images'] as List<UpdateThumbnail>;
  List<UpdateThumbnail> previousThumbnails =
      images.where((element) => element.id != null).map((e) => e).toList();
  List<XFile>? xFiles =
      images
          .where((element) => element.file != null)
          .map((e) => e.file!)
          .toList();
  List<MultipartFile?> multipartFiles = await convertFilesToMultipart(
    files: xFiles,
    name: 'thumbnails_images.jpg',
  );

  // Create the form data
  FormData formData = FormData.fromMap({
    'thumbnail': thumbnailFile,
    ...data
      ..remove('thumbnail_image')
      ..remove('thumbnails_images'),
  });

  // Handle sub_category fields with indexed keys
  if (data['sub_category'] is List) {
    List<dynamic> subCategories = data['sub_category'];
    for (int i = 0; i < subCategories.length; i++) {
      formData.fields.add(
        MapEntry('sub_category[$i]', subCategories[i].toString()),
      );
    }
  }
  formData.fields.removeWhere((e) => e.key == 'sub_category');

  // Handle color fields with indexed keys
  if (data['color'] is List) {
    List<dynamic> colors = data['color'];
    for (int i = 0; i < colors.length; i++) {
      formData.fields.add(MapEntry('color[$i][id]', colors[i].toString()));
    }
  }
  formData.fields.removeWhere((e) => e.key == 'color');

  // Handle size fields with indexed keys
  if (data['size'] is List) {
    List<dynamic> sizes = data['size'];
    for (int i = 0; i < sizes.length; i++) {
      formData.fields.add(MapEntry('size[$i]', sizes[i].toString()));
    }
  }
  formData.fields.removeWhere((e) => e.key == 'size');

  // Add the previous thumbnails to the form data
  for (int i = 0; i < previousThumbnails.length; i++) {
    formData.fields.add(
      MapEntry(
        'previousThumbnail[$i][id]',
        previousThumbnails[i].id.toString(),
      ),
    );
  }

  // Add the thumbnails files to the form data
  for (int i = 0; i < multipartFiles.length; i++) {
    formData.files.addAll([
      MapEntry('previousThumbnail[$i][file]', multipartFiles[i]!),
    ]);
  }

  return formData;
}

/// Converts a list of files to a list of MultipartFile
Future<List<MultipartFile?>> convertFilesToMultipart({
  required List<XFile> files,
  required String name,
}) async {
  List<File> filesList = files.map((file) => File(file.path)).toList();
  List<MultipartFile?> multipartFiles = await Future.wait(
    filesList.map((file) => convertFileToMultipart(file: file)),
  );
  multipartFiles.removeWhere((e) => e == null);
  return multipartFiles;
}

/// Converts a file to a MultipartFile
Future<MultipartFile?> convertFileToMultipart({required File? file}) async {
  return file != null
      ? await MultipartFile.fromFile(file.path, filename: 'thumbnail.jpg')
      : null;
}
