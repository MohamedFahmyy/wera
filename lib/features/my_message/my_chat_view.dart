import 'package:flutter/material.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/layouts/my_chat_layout.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/shop_message_model/shop.dart';
import 'package:razin_commerce_seller_flutter/features/my_message/model/shop_message_model/user.dart';

class MyChatView extends StatelessWidget {
  final User user;
  const MyChatView({super.key, required this.user});

  @override
  Widget build(BuildContext context) {
    return MyChatLayout(user: user);
  }
}
