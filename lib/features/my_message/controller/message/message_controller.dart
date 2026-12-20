import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:razin_commerce_seller_flutter/features/common/models/common_model.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/message/message_service.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/message_model/message_model.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/message_model/messages.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/shop_message_model/shop_message_model.dart';

final storeMessageControllerProvider =
    StateNotifierProvider<StoreMessageController, bool>(
      (ref) => StoreMessageController(ref),
    );
final sendMessageControllerProvider =
    StateNotifierProvider<SendMessageController, bool>(
      (ref) => SendMessageController(ref),
    );

final getMessageControllerProvider = StateNotifierProvider.autoDispose<
  GetMessageController,
  AsyncValue<List<Messages>>
>((ref) => GetMessageController(ref));

final getCustomerControllerProvider = StateNotifierProvider.autoDispose<
  GetCustomerController,
  AsyncValue<ShopMessageModel?>
>((ref) => GetCustomerController(ref));

final getTotalUnreadMessagesControllerProvider =
    StateNotifierProvider.autoDispose<
      GetTotalUnreadMessagesController,
      AsyncValue<int?>
    >((ref) => GetTotalUnreadMessagesController(ref));

class StoreMessageController extends StateNotifier<bool> {
  final Ref ref;
  StoreMessageController(this.ref) : super(false);

  Future<CommonResponseModel> storeMessage({
    required int shopId,
    required int userId,
    int? productId,
    String? type,
  }) async {
    try {
      state = true;
      final response = await ref
          .read(messageServiceProvider)
          .storeMessage(
            shopId: shopId,
            userId: userId,
            productId: productId,
            type: "user",
          );
      state = false;
      return CommonResponseModel(
        status: true,
        message: response.data['message'],
      );
    } catch (error) {
      debugPrint(error.toString());
      if (mounted) {
        state = false;
      }

      return CommonResponseModel(status: false, message: error.toString());
    }
  }
}

class SendMessageController extends StateNotifier<bool> {
  final Ref ref;
  SendMessageController(this.ref) : super(false);

  Future<CommonResponseModel> sendMessage({
    required int shopId,
    String? type,
    required String message,
  }) async {
    try {
      state = true;
      final response = await ref
          .read(messageServiceProvider)
          .sendMessage(userId: shopId, message: message, type: "shop");
      state = false;
      return CommonResponseModel(
        status: true,
        message: response.data['message'],
      );
    } catch (error) {
      debugPrint(error.toString());
      if (mounted) {
        state = false;
      }
      return CommonResponseModel(status: false, message: error.toString());
    }
  }

  Future<CommonResponseModel> getCustomer() async {
    try {
      state = true;
      final response = await ref.read(messageServiceProvider).getCustomer();
      state = false;
      return CommonResponseModel(
        status: true,
        message: response.data['message'],
      );
    } catch (error,stackTrace) {
      debugPrint(error.toString());
      debugPrint(stackTrace.toString());
      state = false;
      return CommonResponseModel(status: false, message: error.toString());
    }
  }
}

class GetMessageController extends StateNotifier<AsyncValue<List<Messages>>> {
  final Ref ref;
  GetMessageController(this.ref) : super(const AsyncValue.data([]));

  int _currentpage = 1;
  final int _perPage = 20;
  bool _hasMore = true;
  bool _isFetching = false;

  Future<void> getMessage({required int userId, bool isInitial = false}) async {
    if (_isFetching || (!_hasMore && !isInitial)) return;

    try {
      if (isInitial) {
        state = const AsyncValue.loading();
        _currentpage = 1;
        _hasMore = true;
      }
      _isFetching = true;
      // state = const AsyncValue.loading();
      final response = await ref
          .read(messageServiceProvider)
          .getMessages(userId: userId, page: _currentpage, perPage: _perPage);

      final messageModel = MessageModel.fromMap(response.data);
      final newMessages = messageModel.data?.data ?? [];
      if (isInitial) {
        state = AsyncValue.data(newMessages);
      } else {
        state = AsyncValue.data([...state.value ?? [], ...newMessages]);
      }
      if (newMessages.length < _perPage) {
        _hasMore = false;
      } else {
        _currentpage++;
      }
    } catch (error, stk) {
      debugPrint(stk.toString());
      debugPrint(error.toString());
      state = AsyncValue.error(error.toString(), stk);
    } finally {
      _isFetching = false;
    }
  }

  Future<void> addNewMessage(Messages newMessage) async {
    final currentState = state.value ?? [];
    state = AsyncValue.data([newMessage, ...currentState]);
  }
}

class GetCustomerController
    extends StateNotifier<AsyncValue<ShopMessageModel?>> {
  final Ref ref;
  GetCustomerController(this.ref) : super(const AsyncValue.loading()) {
    getCustomer();
  }

  Future<void> getCustomer({String? search}) async {
    final previousData = state.valueOrNull;
    if (previousData != null) {
      state = AsyncValue.data(previousData);
    } else {
      state = const AsyncValue.loading();
    }
    try {
      final response = await ref
          .read(messageServiceProvider)
          .getCustomer(search: search);
      final data = response.data;
      final shopList = ShopMessageModel.fromMap(data);
      state = AsyncValue.data(shopList);
    } catch (error, stk) {
      debugPrint(stk.toString());
      debugPrint(error.toString());
      state = AsyncValue.error(error.toString(), stk);
    }
  }
}

class GetTotalUnreadMessagesController extends StateNotifier<AsyncValue<int?>> {
  final Ref ref;
  GetTotalUnreadMessagesController(this.ref)
    : super(const AsyncValue.loading()) {
    getTotalUnreadMessages();
  }

  Future<void> getTotalUnreadMessages() async {
    try {
      final response =
          await ref.read(messageServiceProvider).getTotalUnreadMessages();
      final data = response.data["data"];
      final totalUnreadMessages = data['unread_messages'] ?? 0;
      state = AsyncValue.data(totalUnreadMessages);
    } catch (error, stk) {
      debugPrint(stk.toString());
      debugPrint(error.toString());
    }
  }
}
