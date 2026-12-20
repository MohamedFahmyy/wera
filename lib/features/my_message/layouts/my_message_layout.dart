import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:gap/gap.dart';
import 'package:go_router/go_router.dart';
import 'package:razin_commerce_seller_flutter/config/app_color.dart';
import 'package:razin_commerce_seller_flutter/config/routes.dart';
import 'package:razin_commerce_seller_flutter/config/theme.dart';
import 'package:razin_commerce_seller_flutter/features/common/widgets/custom_text_field.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/message/message_controller.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/controller/pusher/pusher_controller.dart';
import 'package:razin_commerce_seller_flutter/gen/assets.gen.dart';
import 'package:razin_commerce_seller_flutter/generated/l10n.dart';
import 'package:razin_commerce_seller_flutter/utils/global_function.dart';

class MyMessageLayout extends ConsumerStatefulWidget {
  const MyMessageLayout({super.key});

  static TextEditingController nameController = TextEditingController();
  static TextEditingController phoneController = TextEditingController();
  static TextEditingController emailController = TextEditingController();

  @override
  ConsumerState<MyMessageLayout> createState() => _MyMessageLayoutState();
}

class _MyMessageLayoutState extends ConsumerState<MyMessageLayout> {
  final messageController = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(pusherControllerProvider.notifier).init();
      ref.read(getCustomerControllerProvider.notifier).getCustomer();
    });
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      onPopInvokedWithResult: (didPop, result) {
        ref.refresh(getTotalUnreadMessagesControllerProvider);
      },
      child: Scaffold(
        backgroundColor: GlobalFunction.getContainerColor(),
        // backgroundColor: colors(context).light,
        //  backgroundColor: colors(context).accentColor,
        appBar: AppBar(
          title: Text(S.of(context).message),
          surfaceTintColor: Theme.of(context).scaffoldBackgroundColor,
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(0),
            child: Divider(height: 1.h, color: colors(context).accentColor),
          ),
        ),
        body: SingleChildScrollView(
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 16.w),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.start,
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(12.r),
                  child: CustomTextFormField(
                    showName: false,
                    name: '',
                    hintText: S.of(context).searchCustomer,
                    textInputType: TextInputType.text,
                    textInputAction: TextInputAction.search,
                    controller: messageController,
                    borderRadius: 30.r,
                    fillColor: colors(context).hintTextColor!.withOpacity(0.08),

                    prefixwidget: Container(
                      margin: EdgeInsets.only(
                        left: 16.w,
                        right: 8.w,
                        top: 8.h,
                        bottom: 8.h,
                      ),
                      child: SvgPicture.asset(Assets.svg.searchHome),
                    ),
                    onChanged: (value) async {
                      await Future.delayed(const Duration(milliseconds: 300));
                      ref
                          .read(getCustomerControllerProvider.notifier)
                          .getCustomer(search: value);
                    },
                    validator: (value) {
                      return null;
                    },
                  ),
                ),
                Gap(8.h),
                ref
                    .watch(getCustomerControllerProvider)
                    .when(
                      data: (data) {
                        return ListView.separated(
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          itemCount: data?.data?.data?.length ?? 0,
                          separatorBuilder:
                              (context, index) =>
                                  Gap(1.h, color: Colors.grey.shade200),
                          itemBuilder: (context, index) {
                            final message = data?.data?.data?[index];
                            // PusherService()
                            //     .subscribeToUserChannel(message?.shop?.id ?? 0);
                            return ListTile(
                              titleAlignment: ListTileTitleAlignment.top,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                              tileColor:
                                  message?.unreadMessageUser == 0
                                      ? Colors.transparent
                                      : colors(
                                        context,
                                      ).primaryColor!.withValues(alpha: 0.2),
                              onTap: () {
                                context.push(
                                  Routes.myChatView,
                                  extra: message?.user,
                                );
                                // context.nav.pushNamed(
                                //   Routes.getChatViewRouteName(
                                //     AppConstants.appServiceName,
                                //   ),
                                //   arguments: message?.shop,
                                // );
                              },
                              leading: CachedNetworkImage(
                                fit: BoxFit.cover,
                                width: 50.w,
                                height: 50.h,
                                imageUrl: message?.user?.profilePhoto ?? "",
                                errorWidget: (context, url, error) {
                                  return const Icon(Icons.person);
                                },
                              ),
                              title: Text(
                                message?.user?.name ?? "",
                                style: Theme.of(
                                  context,
                                ).textTheme.bodyLarge?.copyWith(
                                  fontSize: 16.sp,
                                  color:
                                      message?.unreadMessageUser == 0
                                          ? colors(
                                            context,
                                          ).textColor!.withValues(alpha: 0.7)
                                          : colors(context).textColor,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              subtitle: Text(
                                message?.lastMessage ?? "",
                                style: Theme.of(
                                  context,
                                ).textTheme.bodyMedium?.copyWith(
                                  fontSize: 14.sp,
                                  fontWeight: FontWeight.w400,
                                  color: colors(context).hintTextColor,
                                ),
                              ),
                              trailing: Padding(
                                padding: const EdgeInsets.only(top: 8.0),
                                child: Text(
                                  message?.lastMessageTime ?? "",
                                  style: Theme.of(context).textTheme.bodySmall
                                      ?.copyWith(color: AppStaticColor.gray),
                                ),
                              ),
                            );
                          },
                        );
                      },
                      error:
                          (error, stk) => Center(child: Text(error.toString())),
                      loading: () {
                        return const Center(child: CircularProgressIndicator());
                      },
                    ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

enum OrderStatus {
  all,
  pending,
  confirm,
  processing,
  onTheWay,
  delivered,
  canceled,
}
