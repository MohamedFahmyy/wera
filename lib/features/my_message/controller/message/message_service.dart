import 'package:dio/dio.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/message/message_provider_base.dart';
import 'package:razin_commerce_seller_flutter/utils/api_client.dart';

final messageServiceProvider = Provider((ref) => MessageService(ref));

class MessageService implements MessageProviderBase {
  final Ref ref;
  MessageService(this.ref);

  @override
  Future<Response> getCustomer({String? search}) async {
    final response = await ref
        .read(apiClientProvider)
        .get(AppConstants.getUserList, query: {'search': search});
    return response;
  }

  @override
  Future<Response> getMessages({
    required int userId,
    required int page,
    required int perPage,
  }) {
    final response = ref
        .read(apiClientProvider)
        .get(
          AppConstants.getMessage,
          query: {'user_id': userId, 'page': page, 'per_page': perPage},
        );
    return response;
  }

  @override
  Future<Response> sendMessage({
    required int userId,
    required String type,
    required String message,
  }) {
    final response = ref
        .read(apiClientProvider)
        .post(
          AppConstants.sendMessage,
          data: {'user_id': userId, 'type': type, 'message': message},
        );
    return response;
  }

  @override
  Future<Response> storeMessage({
    required int shopId,
    required int userId,
    int? productId,
    required String type,
  }) {
    final response = ref
        .read(apiClientProvider)
        .post(
          AppConstants.storeMessage,
          data: {
            'shop_id': shopId,
            'user_id': userId,
            'product_id': productId,
            'type': type,
          },
        );
    return response;
  }

  @override
  Future<Response> getTotalUn({
    required int shopId,
    required int page,
    required int perPage,
  }) {
    final response = ref
        .read(apiClientProvider)
        .get(
          AppConstants.getMessage,
          query: {'shop_id': shopId, 'page': page, 'per_page': perPage},
        );
    return response;
  }

  @override
  Future<Response> getTotalUnreadMessages() async {
    // Map<dynamic, dynamic>? userInfo = Hive.box(
    //   AppConstants.userBox,
    // ).get(AppConstants.userData);
    // final userId = userInfo?['id'];

    final saveUser = await ref.read(hiveServiceProvider).getUserInfo();
    debugPrint("User ID: ${saveUser?.shop?.id}");

    final response = ref
        .read(apiClientProvider)
        .get(
          AppConstants.unreadMessage,
          query: {'shop_id': saveUser?.shop?.id},
        );
    return response;
  }
}
