import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/app_text_style.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/providers/common_provider.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/components/product_card_widget.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/message/message_controller.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/pusher/pusher_controller.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/message_model/messages.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/message_model/shop.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/shop_message_model/product.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/shop_message_model/user.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class MyChatLayout extends ConsumerStatefulWidget {
  final User user;
  const MyChatLayout({super.key, required this.user});

  @override
  ConsumerState<MyChatLayout> createState() => _MyChatLayoutState();
}

class _MyChatLayoutState extends ConsumerState<MyChatLayout> {
  final TextEditingController messageController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(pusherControllerProvider.notifier).init();
      ref
          .read(getMessageControllerProvider.notifier)
          .getMessage(userId: widget.user.id ?? 0, isInitial: true);
      _scrollToBottom();
    });

    _scrollController.addListener(() {
      if (_scrollController.position.pixels >=
          _scrollController.position.maxScrollExtent - 20) {
        ref
            .read(getMessageControllerProvider.notifier)
            .getMessage(userId: widget.user.id ?? 0);
      }
    });
  }

  void _scrollToBottom() {
    Future.delayed(const Duration(milliseconds: 100), () {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.minScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      onPopInvokedWithResult: (result, t) {
        ref.read(getCustomerControllerProvider.notifier).getCustomer();
        ref.invalidate(getTotalUnreadMessagesControllerProvider);
      },
      child: Scaffold(
        backgroundColor: Colors.white,
        appBar: AppBar(
          titleSpacing: 0,
          surfaceTintColor: Theme.of(context).scaffoldBackgroundColor,
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(0),
            child: Divider(color: Colors.grey.shade100, height: 0.5.h),
          ),
          title: Row(
            children: [
              ClipOval(
                child: CachedNetworkImage(
                  fit: BoxFit.cover,
                  imageUrl: widget.user.profilePhoto ?? '',
                  width: 40.w,
                  height: 40.h,
                ),
              ),
              SizedBox(width: 10.w),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    widget.user.name ?? '',
                    style: AppTextStyle(context: context).text16B400.copyWith(
                      fontSize: 16.sp,
                      color: colors(context).textColor,
                    ),
                  ),
                  Text(
                    widget.user.lastOnline == true ? "Active" : "Inactive",
                    style: AppTextStyle(context: context).text16B400.copyWith(
                      fontSize: 12.sp,
                      color:
                          widget.user.lastOnline == true
                              ? Colors.green
                              : Colors.grey,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        body: ref
            .watch(getMessageControllerProvider)
            .when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error:
                  (error, stackTrace) => Center(
                    child: Text(
                      error.toString(),
                      style: const TextStyle(color: Colors.red),
                    ),
                  ),
              data: (data) {
                // _scrollToBottom();
                final messages = data ?? [];
                return Column(
                  children: [
                    // Messages
                    Expanded(
                      child:
                          messages.isEmpty
                              ? const Center(
                                child: Text(
                                  "No messages yet",
                                  style: TextStyle(color: Colors.grey),
                                ),
                              )
                              : ListView.builder(
                                controller: _scrollController,
                                reverse: true,
                                padding: EdgeInsets.symmetric(
                                  horizontal: 2.w,
                                  vertical: 8.h,
                                ),
                                itemCount: messages.length,
                                itemBuilder: (context, index) {
                                  final message = messages[index];
                                  final bool isMe = message.type == "shop";
                                  bool isFirstOfGroup = true;
                                  if (index < messages.length - 1) {
                                    final next = messages[index + 1];
                                    isFirstOfGroup = message.type != next.type;
                                  }
                                  debugPrint(
                                    "product: ${message.product?.toJson()}",
                                  );

                                  return Padding(
                                    padding: EdgeInsets.only(bottom: 8.0.h),
                                    child: _buildMessage(
                                      isMe: isMe,
                                      text: message.message ?? "",
                                      showAvatar: isFirstOfGroup,
                                      imageUrl:
                                          isMe
                                              ? message.shop?.logo ?? ''
                                              : message.user?.profilePhoto,
                                      product: message.product,
                                      dateTime:
                                          message.createdAt ?? DateTime.now(),
                                    ),
                                  );
                                },
                              ),
                    ),

                    // Input Field
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: 12.w,
                        vertical: 8.h,
                      ),
                      decoration: BoxDecoration(
                        border: Border(
                          top: BorderSide(color: Colors.grey.shade300),
                        ),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: Form(
                              key: _formKey,
                              child: TextFormField(
                                controller: messageController,
                                validator: (value) {
                                  if (value == null || value.isEmpty) {
                                    return "Value cannot be empty";
                                  }
                                  return null;
                                },
                                decoration: InputDecoration(
                                  hintText: S.of(context).typeMessage,
                                  hintStyle: TextStyle(fontSize: 14.sp),
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(25.r),
                                    borderSide: const BorderSide(
                                      color: Colors.brown,
                                    ),
                                  ),
                                  enabledBorder: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(25.r),
                                    borderSide: BorderSide(
                                      color: Colors.grey.shade300,
                                    ),
                                  ),
                                  focusedBorder: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(25.r),
                                    borderSide: BorderSide(
                                      color: colors(context).primaryColor!,
                                    ),
                                  ),
                                  contentPadding: EdgeInsets.symmetric(
                                    horizontal: 16.w,
                                    vertical: 10.h,
                                  ),
                                  suffixIcon:
                                  //  ref
                                  //         .watch(sendMessageControllerProvider)
                                  //     ? SizedBox(
                                  //         width: 20.w,
                                  //         height: 20.h,
                                  //         child: Padding(
                                  //           padding: const EdgeInsets.all(8.0),
                                  //           child: CircularProgressIndicator(),
                                  //         ))
                                  //     :
                                  IconButton(
                                   icon: SvgPicture.asset(
                                      Assets.svg.sendRight,
                                  colorFilter: ColorFilter.mode(
                                 colors(context).primaryColor!,
                                  BlendMode.srcIn,
                             ),
                                  ),

                                    onPressed: () async {
                                      if (_formKey.currentState!.validate()) {
                                        final saveUser =
                                            await ref
                                                .read(hiveServiceProvider)
                                                .getUserInfo();
                                        Shop? shop;
                                        if (saveUser != null) {
                                          shop = Shop(
                                            name: saveUser.shop?.name,
                                            id: saveUser.shop?.id,
                                            logo: saveUser.shop?.logo,
                                          );
                                        }
                                        final messageText =
                                            messageController.text;
                                        final messageModel = Messages(
                                          type: "shop",
                                          message: messageController.text,
                                          shop: shop,
                                        );
                                        ref
                                            .read(
                                              getMessageControllerProvider
                                                  .notifier,
                                            )
                                            .addNewMessage(messageModel)
                                            .then((val) async {
                                              messageController.clear();
                                              await ref
                                                  .read(
                                                    sendMessageControllerProvider
                                                        .notifier,
                                                  )
                                                  .sendMessage(
                                                    shopId: widget.user.id ?? 0,
                                                    message: messageText,
                                                  );
                                            });
                                      }
                                    },
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    Gap(19.h),
                  ],
                );
              },
            ),
      ),
    );
  }

  Widget _buildMessage({
    required bool isMe,
    String? text,
    ProductMessage? product,
    required bool showAvatar,
    String? imageUrl,
    required DateTime dateTime,
  }) {
    debugPrint("productisnull: ${product?.thumbnail}");
    return Align(
      alignment: isMe ? Alignment.centerRight : Alignment.centerLeft,
      child: Row(
        mainAxisAlignment:
            isMe ? MainAxisAlignment.end : MainAxisAlignment.start,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (!isMe && showAvatar) ...[
            Padding(
              padding: EdgeInsets.only(left: 16.0, right: 8.0.w, top: 4.h),
              child: ClipOval(
                child: CachedNetworkImage(
                  fit: BoxFit.cover,
                  imageUrl: imageUrl ?? '',
                  width: 30.w,
                  height: 30.h,
                  errorWidget: (context, url, error) => const SizedBox(),
                ),
              ),
            ),
          ] else ...{
            SizedBox(width: 8.w),
            Padding(
              padding: const EdgeInsets.only(left: 16.0),
              child: SizedBox(width: 30.w, height: 30.h),
            ),
          },
          product != null && (text == null || text.isEmpty)
              ? ProductMessageCard(product: product)
              : Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment:
                    isMe ? CrossAxisAlignment.end : CrossAxisAlignment.start,
                children: [
                  Container(
                    margin: EdgeInsets.symmetric(vertical: 4.h),
                    padding: EdgeInsets.symmetric(
                      horizontal: 14.w,
                      vertical: 10.h,
                    ),
                    constraints: BoxConstraints(maxWidth: 260.w),
                    decoration: BoxDecoration(
                      color:
                          isMe
                              ? colors(context).primaryColor!
                              : Colors.grey.shade200,
                      borderRadius: BorderRadius.circular(16.r),
                    ),
                    child: Text(
                      text ?? '',
                      style: TextStyle(
                        color: isMe ? Colors.white : Colors.black87,
                      ),
                    ),
                  ),
                  SizedBox(height: 8.h),
                  Text(
                    GlobalFunction.formatMessageDateTime(dateTime),
                    style: AppTextStyle(context: context).text14B400.copyWith(
                      fontSize: 10.sp,
                      color: AppStaticColor.gray,
                    ),
                  ),
                ],
              ),
          if (isMe && showAvatar) ...[
            SizedBox(width: 8.w),
            Padding(
              padding: EdgeInsets.only(right: 16.0, top: 4.h),
              child: ClipOval(
                child: CachedNetworkImage(
                  fit: BoxFit.cover,
                  imageUrl: imageUrl ?? '',
                  width: 30.w,
                  height: 30.h,
                  errorWidget: (context, url, error) => const SizedBox(),
                ),
              ),
            ),
          ] else ...{
            SizedBox(width: 8.w),
            Padding(
              padding: const EdgeInsets.only(right: 16.0),
              child: SizedBox(width: 30.w, height: 30.h),
            ),
          },
        ],
      ),
    );
  }
}
