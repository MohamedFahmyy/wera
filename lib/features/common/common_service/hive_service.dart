import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive/hive.dart';
import 'package:razin_commerce_seller_flutter/config/app_constants.dart';
import 'package:razin_commerce_seller_flutter/features/auth/models/login_response_model/user.dart';

class HiveService {
  final Ref ref;
  HiveService({required this.ref});

  // Save auth token
  Future<void> saveToken({required String token}) async {
    await Hive.openBox(
      AppConstants.authBox,
    ).then((box) => [box.put(AppConstants.authToken, token)]);
  }

  Future setPrimaryColor({required String color}) async {
    final box = Hive.box(AppConstants.appSettingsBox);
    box.put(AppConstants.primaryColor, color);
  }

  Future setAppTheme({required bool isDarkTheme}) async {
    final appSettingsBox = Hive.box(AppConstants.appSettingsBox);
    appSettingsBox.put(AppConstants.isDarkTheme, isDarkTheme);
  }

  Future setAppLocale({required String appLocale}) async {
    final appSettingsBox = Hive.box(AppConstants.appSettingsBox);
    appSettingsBox.put(AppConstants.appLocal, appLocale);
  }

  String getAppLocale() {
    final appSettingsBox = Hive.box(AppConstants.appSettingsBox);
    return appSettingsBox.get(AppConstants.appLocal, defaultValue: 'en');
  }

  // Get auth token
  Future<String?> getToken() async {
    final box = await Hive.openBox(AppConstants.authBox);
    final value = box.get(AppConstants.authToken);
    return value;
  }

  Future<void> clearToken() async {
    final box = await Hive.openBox(AppConstants.authBox);
    box.delete(AppConstants.authToken);
  }

  Future saveUserInfo({required LoginUser userInfo}) async {
    final userBox = await Hive.openBox(AppConstants.userBox);
    userBox.put(AppConstants.userData, userInfo.toMap());
  }

  Future<LoginUser?> getUserInfo() async {
    final userBox = await Hive.openBox(AppConstants.userBox);
    Map<dynamic, dynamic>? userInfo = userBox.get(AppConstants.userData);
    if (userInfo != null) {
      // Map<String, dynamic> userInfoStringKeys =
      //     userInfo.cast<String, dynamic>();
      // final userMap = userInfo.map(
      //   (key, value) => MapEntry(key.toString(), value),
      // );
      LoginUser user = LoginUser.fromMap(userInfo);
      return user;
    }
    return null;
  }
}
