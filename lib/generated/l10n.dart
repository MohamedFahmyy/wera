// GENERATED CODE - DO NOT MODIFY BY HAND
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'intl/messages_all.dart';

// **************************************************************************
// Generator: Flutter Intl IDE plugin
// Made by Localizely
// **************************************************************************

// ignore_for_file: non_constant_identifier_names, lines_longer_than_80_chars
// ignore_for_file: join_return_with_assignment, prefer_final_in_for_each
// ignore_for_file: avoid_redundant_argument_values, avoid_escaping_inner_quotes

class S {
  S();

  static S? _current;

  static S get current {
    assert(
      _current != null,
      'No instance of S was loaded. Try to initialize the S delegate before accessing S.current.',
    );
    return _current!;
  }

  static const AppLocalizationDelegate delegate = AppLocalizationDelegate();

  static Future<S> load(Locale locale) {
    final name =
        (locale.countryCode?.isEmpty ?? false)
            ? locale.languageCode
            : locale.toString();
    final localeName = Intl.canonicalizedLocale(name);
    return initializeMessages(localeName).then((_) {
      Intl.defaultLocale = localeName;
      final instance = S();
      S._current = instance;

      return instance;
    });
  }

  static S of(BuildContext context) {
    final instance = S.maybeOf(context);
    assert(
      instance != null,
      'No instance of S present in the widget tree. Did you add S.delegate in localizationsDelegates?',
    );
    return instance!;
  }

  static S? maybeOf(BuildContext context) {
    return Localizations.of<S>(context, S);
  }

  /// `Welcome back!`
  String get welcomeBack {
    return Intl.message(
      'Welcome back!',
      name: 'welcomeBack',
      desc: '',
      args: [],
    );
  }

  /// `Phone or Email`
  String get phoneOrEmail {
    return Intl.message(
      'Phone or Email',
      name: 'phoneOrEmail',
      desc: '',
      args: [],
    );
  }

  /// `Password`
  String get password {
    return Intl.message('Password', name: 'password', desc: '', args: []);
  }

  /// `Forgot Password?`
  String get forgotPassword {
    return Intl.message(
      'Forgot Password?',
      name: 'forgotPassword',
      desc: '',
      args: [],
    );
  }

  /// `Log in`
  String get login {
    return Intl.message('Log in', name: 'login', desc: '', args: []);
  }

  /// `Don't have an account?`
  String get dontHaveAnAccount {
    return Intl.message(
      'Don\'t have an account?',
      name: 'dontHaveAnAccount',
      desc: '',
      args: [],
    );
  }

  /// `Register Now`
  String get registerNow {
    return Intl.message(
      'Register Now',
      name: 'registerNow',
      desc: '',
      args: [],
    );
  }

  /// `Enter your registered email address, we'll send you an OTP code to reset your password.`
  String get enterRegisterEmailAddress {
    return Intl.message(
      'Enter your registered email address, we\'ll send you an OTP code to reset your password.',
      name: 'enterRegisterEmailAddress',
      desc: '',
      args: [],
    );
  }

  /// `Email`
  String get email {
    return Intl.message('Email', name: 'email', desc: '', args: []);
  }

  /// `Enter Email Address`
  String get enterEmail {
    return Intl.message(
      'Enter Email Address',
      name: 'enterEmail',
      desc: '',
      args: [],
    );
  }

  /// `Send OTP`
  String get sendOtp {
    return Intl.message('Send OTP', name: 'sendOtp', desc: '', args: []);
  }

  /// `First Name`
  String get firstName {
    return Intl.message('First Name', name: 'firstName', desc: '', args: []);
  }

  /// `Last Name`
  String get lastName {
    return Intl.message('Last Name', name: 'lastName', desc: '', args: []);
  }

  /// `Enter First Name`
  String get enterFirstName {
    return Intl.message(
      'Enter First Name',
      name: 'enterFirstName',
      desc: '',
      args: [],
    );
  }

  /// `Enter Last Name`
  String get enterLastName {
    return Intl.message(
      'Enter Last Name',
      name: 'enterLastName',
      desc: '',
      args: [],
    );
  }

  /// `Enter Email Address`
  String get emailAddrees {
    return Intl.message(
      'Enter Email Address',
      name: 'emailAddrees',
      desc: '',
      args: [],
    );
  }

  /// `Gender`
  String get gender {
    return Intl.message('Gender', name: 'gender', desc: '', args: []);
  }

  /// `Select`
  String get select {
    return Intl.message('Select', name: 'select', desc: '', args: []);
  }

  /// `Date of Birth`
  String get dateOfBirth {
    return Intl.message(
      'Date of Birth',
      name: 'dateOfBirth',
      desc: '',
      args: [],
    );
  }

  /// `Add a Profile Photo`
  String get addProfilePhoto {
    return Intl.message(
      'Add a Profile Photo',
      name: 'addProfilePhoto',
      desc: '',
      args: [],
    );
  }

  /// `Procced Next`
  String get proccedNext {
    return Intl.message(
      'Procced Next',
      name: 'proccedNext',
      desc: '',
      args: [],
    );
  }

  /// `Take Photo`
  String get takePhoto {
    return Intl.message('Take Photo', name: 'takePhoto', desc: '', args: []);
  }

  /// `Upload Photo`
  String get uploadPhoto {
    return Intl.message(
      'Upload Photo',
      name: 'uploadPhoto',
      desc: '',
      args: [],
    );
  }

  /// `Enter OTP`
  String get enterOpt {
    return Intl.message('Enter OTP', name: 'enterOpt', desc: '', args: []);
  }

  /// `We sent OTP code to your email address`
  String get weSentOtp {
    return Intl.message(
      'We sent OTP code to your email address',
      name: 'weSentOtp',
      desc: '',
      args: [],
    );
  }

  /// `Confirm OTP`
  String get confirmOtp {
    return Intl.message('Confirm OTP', name: 'confirmOtp', desc: '', args: []);
  }

  /// `Resend Code`
  String get resendCode {
    return Intl.message('Resend Code', name: 'resendCode', desc: '', args: []);
  }

  /// `Resend`
  String get resend {
    return Intl.message('Resend', name: 'resend', desc: '', args: []);
  }

  /// `sec`
  String get sec {
    return Intl.message('sec', name: 'sec', desc: '', args: []);
  }

  /// `ORDER OVERVIEW`
  String get orderOverview {
    return Intl.message(
      'ORDER OVERVIEW',
      name: 'orderOverview',
      desc: '',
      args: [],
    );
  }

  /// `Pending Orders`
  String get pendingOrders {
    return Intl.message(
      'Pending Orders',
      name: 'pendingOrders',
      desc: '',
      args: [],
    );
  }

  /// `Today's Orders`
  String get todaysOrders {
    return Intl.message(
      'Today\'s Orders',
      name: 'todaysOrders',
      desc: '',
      args: [],
    );
  }

  /// `To Pickup`
  String get toPickup {
    return Intl.message('To Pickup', name: 'toPickup', desc: '', args: []);
  }

  /// `To Deliver`
  String get toDeliver {
    return Intl.message('To Deliver', name: 'toDeliver', desc: '', args: []);
  }

  /// `Withdrawable Amount`
  String get withdrawableAmount {
    return Intl.message(
      'Withdrawable Amount',
      name: 'withdrawableAmount',
      desc: '',
      args: [],
    );
  }

  /// `Sales This Month`
  String get salesThisMonth {
    return Intl.message(
      'Sales This Month',
      name: 'salesThisMonth',
      desc: '',
      args: [],
    );
  }

  /// `Sales Statistics`
  String get salesStatistics {
    return Intl.message(
      'Sales Statistics',
      name: 'salesStatistics',
      desc: '',
      args: [],
    );
  }

  /// `Dashboard`
  String get dashboard {
    return Intl.message('Dashboard', name: 'dashboard', desc: '', args: []);
  }

  /// `Orders`
  String get orders {
    return Intl.message('Orders', name: 'orders', desc: '', args: []);
  }

  /// `Today`
  String get today {
    return Intl.message('Today', name: 'today', desc: '', args: []);
  }

  /// `All`
  String get all {
    return Intl.message('All', name: 'all', desc: '', args: []);
  }

  /// `Pending`
  String get pending {
    return Intl.message('Pending', name: 'pending', desc: '', args: []);
  }

  /// `Confirm`
  String get confirm {
    return Intl.message('Confirm', name: 'confirm', desc: '', args: []);
  }

  /// `To Pickup`
  String get toPcikup {
    return Intl.message('To Pickup', name: 'toPcikup', desc: '', args: []);
  }

  /// `To Delivery`
  String get toDelivery {
    return Intl.message('To Delivery', name: 'toDelivery', desc: '', args: []);
  }

  /// `Deliverd`
  String get deliverd {
    return Intl.message('Deliverd', name: 'deliverd', desc: '', args: []);
  }

  /// `Order Details`
  String get orderDetails {
    return Intl.message(
      'Order Details',
      name: 'orderDetails',
      desc: '',
      args: [],
    );
  }

  /// `Order Items`
  String get orderItems {
    return Intl.message('Order Items', name: 'orderItems', desc: '', args: []);
  }

  /// `ORder Placed`
  String get orderPlaced {
    return Intl.message(
      'ORder Placed',
      name: 'orderPlaced',
      desc: '',
      args: [],
    );
  }

  /// `Order Amount`
  String get orderAmount {
    return Intl.message(
      'Order Amount',
      name: 'orderAmount',
      desc: '',
      args: [],
    );
  }

  /// `Payment Method`
  String get paymentMethod {
    return Intl.message(
      'Payment Method',
      name: 'paymentMethod',
      desc: '',
      args: [],
    );
  }

  /// `Download Invoice`
  String get downloadInvoice {
    return Intl.message(
      'Download Invoice',
      name: 'downloadInvoice',
      desc: '',
      args: [],
    );
  }

  /// `Shipping Info`
  String get shippingInfo {
    return Intl.message(
      'Shipping Info',
      name: 'shippingInfo',
      desc: '',
      args: [],
    );
  }

  /// `Picked Up`
  String get pickedUp {
    return Intl.message('Picked Up', name: 'pickedUp', desc: '', args: []);
  }

  /// `Assign For Delivery`
  String get assignForDelivery {
    return Intl.message(
      'Assign For Delivery',
      name: 'assignForDelivery',
      desc: '',
      args: [],
    );
  }

  /// `Wallet`
  String get wallet {
    return Intl.message('Wallet', name: 'wallet', desc: '', args: []);
  }

  /// `Sales in`
  String get salesIn {
    return Intl.message('Sales in', name: 'salesIn', desc: '', args: []);
  }

  /// `Commission`
  String get commission {
    return Intl.message('Commission', name: 'commission', desc: '', args: []);
  }

  /// `Profit`
  String get profit {
    return Intl.message('Profit', name: 'profit', desc: '', args: []);
  }

  /// `Withdrawal Request`
  String get withdrawalRequest {
    return Intl.message(
      'Withdrawal Request',
      name: 'withdrawalRequest',
      desc: '',
      args: [],
    );
  }

  /// `Lifetime Sales`
  String get lifetimeSales {
    return Intl.message(
      'Lifetime Sales',
      name: 'lifetimeSales',
      desc: '',
      args: [],
    );
  }

  /// `Withdrawal History`
  String get WithdrawalHistory {
    return Intl.message(
      'Withdrawal History',
      name: 'WithdrawalHistory',
      desc: '',
      args: [],
    );
  }

  /// `Online`
  String get online {
    return Intl.message('Online', name: 'online', desc: '', args: []);
  }

  /// `Products`
  String get products {
    return Intl.message('Products', name: 'products', desc: '', args: []);
  }

  /// `Theme Mode`
  String get themeMode {
    return Intl.message('Theme Mode', name: 'themeMode', desc: '', args: []);
  }

  /// `User Info`
  String get userInfo {
    return Intl.message('User Info', name: 'userInfo', desc: '', args: []);
  }

  /// `Full Name`
  String get fullName {
    return Intl.message('Full Name', name: 'fullName', desc: '', args: []);
  }

  /// `Phone Number`
  String get phoneNumber {
    return Intl.message(
      'Phone Number',
      name: 'phoneNumber',
      desc: '',
      args: [],
    );
  }

  /// `Shop Info`
  String get shopInfo {
    return Intl.message('Shop Info', name: 'shopInfo', desc: '', args: []);
  }

  /// `Shop Name`
  String get shopName {
    return Intl.message('Shop Name', name: 'shopName', desc: '', args: []);
  }

  /// `Shop Phone Number`
  String get shopPhoneNumber {
    return Intl.message(
      'Shop Phone Number',
      name: 'shopPhoneNumber',
      desc: '',
      args: [],
    );
  }

  /// `Address`
  String get address {
    return Intl.message('Address', name: 'address', desc: '', args: []);
  }

  /// `Description`
  String get description {
    return Intl.message('Description', name: 'description', desc: '', args: []);
  }

  /// `Shop Banners`
  String get shopBanners {
    return Intl.message(
      'Shop Banners',
      name: 'shopBanners',
      desc: '',
      args: [],
    );
  }

  /// `Update`
  String get update {
    return Intl.message('Update', name: 'update', desc: '', args: []);
  }

  /// `Shop Logo`
  String get shopLogo {
    return Intl.message('Shop Logo', name: 'shopLogo', desc: '', args: []);
  }

  /// `Shop Settings`
  String get shopSettings {
    return Intl.message(
      'Shop Settings',
      name: 'shopSettings',
      desc: '',
      args: [],
    );
  }

  /// `Delivery Charge`
  String get deliveryCharge {
    return Intl.message(
      'Delivery Charge',
      name: 'deliveryCharge',
      desc: '',
      args: [],
    );
  }

  /// `Estimated Delivery Time`
  String get EstimatedDeliveryTime {
    return Intl.message(
      'Estimated Delivery Time',
      name: 'EstimatedDeliveryTime',
      desc: '',
      args: [],
    );
  }

  /// `Opening Time`
  String get openingTime {
    return Intl.message(
      'Opening Time',
      name: 'openingTime',
      desc: '',
      args: [],
    );
  }

  /// `Closing Time`
  String get closingTime {
    return Intl.message(
      'Closing Time',
      name: 'closingTime',
      desc: '',
      args: [],
    );
  }

  /// `Off Days`
  String get offDays {
    return Intl.message('Off Days', name: 'offDays', desc: '', args: []);
  }

  /// `Order Id Prefix`
  String get orderIdPrefix {
    return Intl.message(
      'Order Id Prefix',
      name: 'orderIdPrefix',
      desc: '',
      args: [],
    );
  }

  /// `Min. Order Amount`
  String get minOrderAmount {
    return Intl.message(
      'Min. Order Amount',
      name: 'minOrderAmount',
      desc: '',
      args: [],
    );
  }

  /// `Banner`
  String get banner {
    return Intl.message('Banner', name: 'banner', desc: '', args: []);
  }

  /// `New Banner`
  String get newBanner {
    return Intl.message('New Banner', name: 'newBanner', desc: '', args: []);
  }

  /// `Tap to change banner image`
  String get tapToChangeBannerImage {
    return Intl.message(
      'Tap to change banner image',
      name: 'tapToChangeBannerImage',
      desc: '',
      args: [],
    );
  }

  /// `This Year`
  String get thisYear {
    return Intl.message('This Year', name: 'thisYear', desc: '', args: []);
  }

  /// `Last Year`
  String get lastYear {
    return Intl.message('Last Year', name: 'lastYear', desc: '', args: []);
  }

  /// `Reset`
  String get reset {
    return Intl.message('Reset', name: 'reset', desc: '', args: []);
  }

  /// `Cancel`
  String get cancel {
    return Intl.message('Cancel', name: 'cancel', desc: '', args: []);
  }

  /// `Apply`
  String get apply {
    return Intl.message('Apply', name: 'apply', desc: '', args: []);
  }

  /// `This Week`
  String get thisWeek {
    return Intl.message('This Week', name: 'thisWeek', desc: '', args: []);
  }

  /// `Last Week`
  String get lastWeek {
    return Intl.message('Last Week', name: 'lastWeek', desc: '', args: []);
  }

  /// `This Month`
  String get thisMonth {
    return Intl.message('This Month', name: 'thisMonth', desc: '', args: []);
  }

  /// `Last Month`
  String get lastMonth {
    return Intl.message('Last Month', name: 'lastMonth', desc: '', args: []);
  }

  /// `Enter Full Name`
  String get enterFullName {
    return Intl.message(
      'Enter Full Name',
      name: 'enterFullName',
      desc: '',
      args: [],
    );
  }

  /// `is required`
  String get isRequired {
    return Intl.message('is required', name: 'isRequired', desc: '', args: []);
  }

  /// `Offline`
  String get offline {
    return Intl.message('Offline', name: 'offline', desc: '', args: []);
  }

  /// `Days`
  String get days {
    return Intl.message('Days', name: 'days', desc: '', args: []);
  }

  /// `Enter Phone Number`
  String get enterPhoneNumber {
    return Intl.message(
      'Enter Phone Number',
      name: 'enterPhoneNumber',
      desc: '',
      args: [],
    );
  }

  /// `Select Gender`
  String get selectGender {
    return Intl.message(
      'Select Gender',
      name: 'selectGender',
      desc: '',
      args: [],
    );
  }

  /// `Enter Shop Name`
  String get enterShopName {
    return Intl.message(
      'Enter Shop Name',
      name: 'enterShopName',
      desc: '',
      args: [],
    );
  }

  /// `Shop Address`
  String get shopAddress {
    return Intl.message(
      'Shop Address',
      name: 'shopAddress',
      desc: '',
      args: [],
    );
  }

  /// `Enter Shop Address`
  String get enterShopAddress {
    return Intl.message(
      'Enter Shop Address',
      name: 'enterShopAddress',
      desc: '',
      args: [],
    );
  }

  /// `Enter Shop Description`
  String get enterShopDescription {
    return Intl.message(
      'Enter Shop Description',
      name: 'enterShopDescription',
      desc: '',
      args: [],
    );
  }

  /// `Profile`
  String get profile {
    return Intl.message('Profile', name: 'profile', desc: '', args: []);
  }

  /// `Close`
  String get close {
    return Intl.message('Close', name: 'close', desc: '', args: []);
  }

  /// `Ok`
  String get ok {
    return Intl.message('Ok', name: 'ok', desc: '', args: []);
  }

  /// `ORDER ID`
  String get orderId {
    return Intl.message('ORDER ID', name: 'orderId', desc: '', args: []);
  }

  /// `Delivery Between`
  String get deliveryBetween {
    return Intl.message(
      'Delivery Between',
      name: 'deliveryBetween',
      desc: '',
      args: [],
    );
  }

  /// `Location`
  String get location {
    return Intl.message('Location', name: 'location', desc: '', args: []);
  }

  /// `View Details`
  String get viewDetails {
    return Intl.message(
      'View Details',
      name: 'viewDetails',
      desc: '',
      args: [],
    );
  }

  /// `New Order`
  String get newOrder {
    return Intl.message('New Order', name: 'newOrder', desc: '', args: []);
  }

  /// `Enter Phone or Email Address`
  String get enterPhoneOrEmailAddress {
    return Intl.message(
      'Enter Phone or Email Address',
      name: 'enterPhoneOrEmailAddress',
      desc: '',
      args: [],
    );
  }

  /// `Enter Your Password Here`
  String get enterYourPassHere {
    return Intl.message(
      'Enter Your Password Here',
      name: 'enterYourPassHere',
      desc: '',
      args: [],
    );
  }

  /// `Password must be at least 6 characters`
  String get passwordMustBe {
    return Intl.message(
      'Password must be at least 6 characters',
      name: 'passwordMustBe',
      desc: '',
      args: [],
    );
  }

  /// `Enter Password`
  String get enterPassword {
    return Intl.message(
      'Enter Password',
      name: 'enterPassword',
      desc: '',
      args: [],
    );
  }

  /// `Invalid Email`
  String get invalidEmail {
    return Intl.message(
      'Invalid Email',
      name: 'invalidEmail',
      desc: '',
      args: [],
    );
  }

  /// `Create Password`
  String get createPassword {
    return Intl.message(
      'Create Password',
      name: 'createPassword',
      desc: '',
      args: [],
    );
  }

  /// `Confrim Password`
  String get confrimPassword {
    return Intl.message(
      'Confrim Password',
      name: 'confrimPassword',
      desc: '',
      args: [],
    );
  }

  /// `Enter Confrim Password`
  String get enterConfrimPassword {
    return Intl.message(
      'Enter Confrim Password',
      name: 'enterConfrimPassword',
      desc: '',
      args: [],
    );
  }

  /// `Set Password`
  String get setPassword {
    return Intl.message(
      'Set Password',
      name: 'setPassword',
      desc: '',
      args: [],
    );
  }

  /// `Are you sure want to logout?`
  String get areYouSureWantToLogout {
    return Intl.message(
      'Are you sure want to logout?',
      name: 'areYouSureWantToLogout',
      desc: '',
      args: [],
    );
  }

  /// `Logout`
  String get logout {
    return Intl.message('Logout', name: 'logout', desc: '', args: []);
  }

  /// `Message`
  String get message {
    return Intl.message('Message', name: 'message', desc: '', args: []);
  }

  /// `Search Customer`
  String get searchCustomer {
    return Intl.message(
      'Search Customer',
      name: 'searchCustomer',
      desc: '',
      args: [],
    );
  }

  /// `Type a message`
  String get typeMessage {
    return Intl.message(
      'Type a message',
      name: 'typeMessage',
      desc: '',
      args: [],
    );
  }

  /// `Send`
  String get send {
    return Intl.message('Send', name: 'send', desc: '', args: []);
  }

  /// `Amount`
  String get amount {
    return Intl.message('Amount', name: 'amount', desc: '', args: []);
  }

  /// `Status`
  String get status {
    return Intl.message('Status', name: 'status', desc: '', args: []);
  }

  /// `Date`
  String get date {
    return Intl.message('Date', name: 'date', desc: '', args: []);
  }

  /// `Withdraw`
  String get withdraw {
    return Intl.message('Withdraw', name: 'withdraw', desc: '', args: []);
  }

  /// `Items`
  String get items {
    return Intl.message('Items', name: 'items', desc: '', args: []);
  }

  /// `Registration`
  String get registration {
    return Intl.message(
      'Registration',
      name: 'registration',
      desc: '',
      args: [],
    );
  }

  /// `Create New Password`
  String get createNewPassword {
    return Intl.message(
      'Create New Password',
      name: 'createNewPassword',
      desc: '',
      args: [],
    );
  }

  /// `Enter first name`
  String get enterfirstname {
    return Intl.message(
      'Enter first name',
      name: 'enterfirstname',
      desc: '',
      args: [],
    );
  }

  /// `Enter last name`
  String get enterlastname {
    return Intl.message(
      'Enter last name',
      name: 'enterlastname',
      desc: '',
      args: [],
    );
  }

  /// `Last name is required`
  String get lastnameisrequired {
    return Intl.message(
      'Last name is required',
      name: 'lastnameisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Phone is required`
  String get phoneisrequired {
    return Intl.message(
      'Phone is required',
      name: 'phoneisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Email is required`
  String get emailisrequired {
    return Intl.message(
      'Email is required',
      name: 'emailisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Invalid email`
  String get invalidemail {
    return Intl.message(
      'Invalid email',
      name: 'invalidemail',
      desc: '',
      args: [],
    );
  }

  /// `Market Zone`
  String get market_zone {
    return Intl.message('Market Zone', name: 'market_zone', desc: '', args: []);
  }

  /// `Select`
  String get Select {
    return Intl.message('Select', name: 'Select', desc: '', args: []);
  }

  /// `Market zone is required`
  String get market_zone_required {
    return Intl.message(
      'Market zone is required',
      name: 'market_zone_required',
      desc: '',
      args: [],
    );
  }

  /// `Gender is required`
  String get genderisrequired {
    return Intl.message(
      'Gender is required',
      name: 'genderisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Date of Birth`
  String get dateofBirth {
    return Intl.message(
      'Date of Birth',
      name: 'dateofBirth',
      desc: '',
      args: [],
    );
  }

  /// `Date is required`
  String get dateisrequired {
    return Intl.message(
      'Date is required',
      name: 'dateisrequired',
      desc: '',
      args: [],
    );
  }

  /// `yyyy/mm/dd`
  String get yyyymmdd {
    return Intl.message('yyyy/mm/dd', name: 'yyyymmdd', desc: '', args: []);
  }

  /// `Add a Profile Photo`
  String get addaProfilePhoto {
    return Intl.message(
      'Add a Profile Photo',
      name: 'addaProfilePhoto',
      desc: '',
      args: [],
    );
  }

  /// `I accept and agree to the`
  String get iacceptandagreetothe {
    return Intl.message(
      'I accept and agree to the',
      name: 'iacceptandagreetothe',
      desc: '',
      args: [],
    );
  }

  /// `Terms & Conditions`
  String get TermsConditions {
    return Intl.message(
      'Terms & Conditions',
      name: 'TermsConditions',
      desc: '',
      args: [],
    );
  }

  /// `Privacy Policy`
  String get PrivacyPolicy {
    return Intl.message(
      'Privacy Policy',
      name: 'PrivacyPolicy',
      desc: '',
      args: [],
    );
  }

  /// ` And`
  String get and {
    return Intl.message(' And', name: 'and', desc: '', args: []);
  }

  /// ` Souq AL-Ashar Shops `
  String get SouqALAsharShops {
    return Intl.message(
      ' Souq AL-Ashar Shops ',
      name: 'SouqALAsharShops',
      desc: '',
      args: [],
    );
  }

  /// `Procced Next`
  String get ProccedNext {
    return Intl.message(
      'Procced Next',
      name: 'ProccedNext',
      desc: '',
      args: [],
    );
  }

  /// `Submit`
  String get submit {
    return Intl.message('Submit', name: 'submit', desc: '', args: []);
  }

  /// `Products`
  String get prodcuts {
    return Intl.message('Products', name: 'prodcuts', desc: '', args: []);
  }

  /// `Add Product`
  String get addProduct {
    return Intl.message('Add Product', name: 'addProduct', desc: '', args: []);
  }

  /// `No Products`
  String get noProducts {
    return Intl.message('No Products', name: 'noProducts', desc: '', args: []);
  }

  /// `Product Details`
  String get productDetails {
    return Intl.message(
      'Product Details',
      name: 'productDetails',
      desc: '',
      args: [],
    );
  }

  /// `Edit`
  String get edit {
    return Intl.message('Edit', name: 'edit', desc: '', args: []);
  }

  /// `Short Description`
  String get shortDescription {
    return Intl.message(
      'Short Description',
      name: 'shortDescription',
      desc: '',
      args: [],
    );
  }

  /// `General Information`
  String get generalInformation {
    return Intl.message(
      'General Information',
      name: 'generalInformation',
      desc: '',
      args: [],
    );
  }

  /// `Brand`
  String get brand {
    return Intl.message('Brand', name: 'brand', desc: '', args: []);
  }

  /// `Categories`
  String get categories {
    return Intl.message('Categories', name: 'categories', desc: '', args: []);
  }

  /// `Sub Category`
  String get subCategory {
    return Intl.message(
      'Sub Category',
      name: 'subCategory',
      desc: '',
      args: [],
    );
  }

  /// `Color`
  String get color {
    return Intl.message('Color', name: 'color', desc: '', args: []);
  }

  /// `Unit`
  String get unit {
    return Intl.message('Unit', name: 'unit', desc: '', args: []);
  }

  /// `Size`
  String get size {
    return Intl.message('Size', name: 'size', desc: '', args: []);
  }

  /// `Product SKU`
  String get productSKU {
    return Intl.message('Product SKU', name: 'productSKU', desc: '', args: []);
  }

  /// `Price Information`
  String get priceInformation {
    return Intl.message(
      'Price Information',
      name: 'priceInformation',
      desc: '',
      args: [],
    );
  }

  /// `Price`
  String get price {
    return Intl.message('Price', name: 'price', desc: '', args: []);
  }

  /// `Discount Price`
  String get discountPrice {
    return Intl.message(
      'Discount Price',
      name: 'discountPrice',
      desc: '',
      args: [],
    );
  }

  /// `Current Stock Quantity`
  String get currentStockQuantity {
    return Intl.message(
      'Current Stock Quantity',
      name: 'currentStockQuantity',
      desc: '',
      args: [],
    );
  }

  /// `Minimum Order Quantity`
  String get minimumOrderQuantity {
    return Intl.message(
      'Minimum Order Quantity',
      name: 'minimumOrderQuantity',
      desc: '',
      args: [],
    );
  }

  /// `Thumbnail`
  String get thumbnail {
    return Intl.message('Thumbnail', name: 'thumbnail', desc: '', args: []);
  }

  /// `Additional Thumbnails`
  String get additionalThumbnails {
    return Intl.message(
      'Additional Thumbnails',
      name: 'additionalThumbnails',
      desc: '',
      args: [],
    );
  }

  /// `Product Info`
  String get productInfo {
    return Intl.message(
      'Product Info',
      name: 'productInfo',
      desc: '',
      args: [],
    );
  }

  /// `Product Name`
  String get productName {
    return Intl.message(
      'Product Name',
      name: 'productName',
      desc: '',
      args: [],
    );
  }

  /// `Product Name`
  String get product_name {
    return Intl.message(
      'Product Name',
      name: 'product_name',
      desc: '',
      args: [],
    );
  }

  /// `Enter product name`
  String get enterproductname {
    return Intl.message(
      'Enter product name',
      name: 'enterproductname',
      desc: '',
      args: [],
    );
  }

  /// `Short Description`
  String get short_description {
    return Intl.message(
      'Short Description',
      name: 'short_description',
      desc: '',
      args: [],
    );
  }

  /// `The short description may not be greater than 200 characters`
  String get Theshortdescription {
    return Intl.message(
      'The short description may not be greater than 200 characters',
      name: 'Theshortdescription',
      desc: '',
      args: [],
    );
  }

  /// `Enter product description`
  String get enterproductdescription {
    return Intl.message(
      'Enter product description',
      name: 'enterproductdescription',
      desc: '',
      args: [],
    );
  }

  /// `Price Information`
  String get PriceInformation {
    return Intl.message(
      'Price Information',
      name: 'PriceInformation',
      desc: '',
      args: [],
    );
  }

  /// `Product Price`
  String get productPrice {
    return Intl.message(
      'Product Price',
      name: 'productPrice',
      desc: '',
      args: [],
    );
  }

  /// `Discount Price`
  String get DiscountPrice {
    return Intl.message(
      'Discount Price',
      name: 'DiscountPrice',
      desc: '',
      args: [],
    );
  }

  /// `Discount Price`
  String get discount_price {
    return Intl.message(
      'Discount Price',
      name: 'discount_price',
      desc: '',
      args: [],
    );
  }

  /// `Current Stock Quantity`
  String get CurrentStockQuantity {
    return Intl.message(
      'Current Stock Quantity',
      name: 'CurrentStockQuantity',
      desc: '',
      args: [],
    );
  }

  /// `Quantity`
  String get quantity {
    return Intl.message('Quantity', name: 'quantity', desc: '', args: []);
  }

  /// `Minimum Order Quantity`
  String get MinimumOrderQuantity {
    return Intl.message(
      'Minimum Order Quantity',
      name: 'MinimumOrderQuantity',
      desc: '',
      args: [],
    );
  }

  /// `Min Order Quantity`
  String get min_order_quantity {
    return Intl.message(
      'Min Order Quantity',
      name: 'min_order_quantity',
      desc: '',
      args: [],
    );
  }

  /// `Write a description`
  String get Writeadescription {
    return Intl.message(
      'Write a description',
      name: 'Writeadescription',
      desc: '',
      args: [],
    );
  }

  /// `Update Product`
  String get UpdateProduct {
    return Intl.message(
      'Update Product',
      name: 'UpdateProduct',
      desc: '',
      args: [],
    );
  }

  /// `Add Product`
  String get AddProduct {
    return Intl.message('Add Product', name: 'AddProduct', desc: '', args: []);
  }

  /// `Next`
  String get Next {
    return Intl.message('Next', name: 'Next', desc: '', args: []);
  }

  /// `Send a Withdrawal Request`
  String get SendaWithdrawalRequest {
    return Intl.message(
      'Send a Withdrawal Request',
      name: 'SendaWithdrawalRequest',
      desc: '',
      args: [],
    );
  }

  /// `Please enter withdrawal amount and tap send request button`
  String get pleaseenterrwithdrawal {
    return Intl.message(
      'Please enter withdrawal amount and tap send request button',
      name: 'pleaseenterrwithdrawal',
      desc: '',
      args: [],
    );
  }

  /// `Current Balance`
  String get CurrentBalance {
    return Intl.message(
      'Current Balance',
      name: 'CurrentBalance',
      desc: '',
      args: [],
    );
  }

  /// `Payment Method`
  String get PaymentMethod {
    return Intl.message(
      'Payment Method',
      name: 'PaymentMethod',
      desc: '',
      args: [],
    );
  }

  /// `Bank Transfer`
  String get BankTransfer {
    return Intl.message(
      'Bank Transfer',
      name: 'BankTransfer',
      desc: '',
      args: [],
    );
  }

  /// `Enter Amount (USD)`
  String get enterAmountUSD {
    return Intl.message(
      'Enter Amount (USD)',
      name: 'enterAmountUSD',
      desc: '',
      args: [],
    );
  }

  /// `Minimum withdrawal amount is`
  String get minimumWithdrawalAmountIs {
    return Intl.message(
      'Minimum withdrawal amount is',
      name: 'minimumWithdrawalAmountIs',
      desc: '',
      args: [],
    );
  }

  /// `Send Request`
  String get SendRequest {
    return Intl.message(
      'Send Request',
      name: 'SendRequest',
      desc: '',
      args: [],
    );
  }

  /// `Withdrawal`
  String get withdrawal {
    return Intl.message('Withdrawal', name: 'withdrawal', desc: '', args: []);
  }

  /// `Amount is required`
  String get Amountisrequired {
    return Intl.message(
      'Amount is required',
      name: 'Amountisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Invalid amount`
  String get Invalidamount {
    return Intl.message(
      'Invalid amount',
      name: 'Invalidamount',
      desc: '',
      args: [],
    );
  }

  /// `General Information`
  String get GeneralInformation {
    return Intl.message(
      'General Information',
      name: 'GeneralInformation',
      desc: '',
      args: [],
    );
  }

  /// `Category`
  String get category {
    return Intl.message('Category', name: 'category', desc: '', args: []);
  }

  /// `Select Sub Category`
  String get SelectSubCategory {
    return Intl.message(
      'Select Sub Category',
      name: 'SelectSubCategory',
      desc: '',
      args: [],
    );
  }

  /// `Select Brand`
  String get SelectBrand {
    return Intl.message(
      'Select Brand',
      name: 'SelectBrand',
      desc: '',
      args: [],
    );
  }

  /// `Adidas`
  String get Adidas {
    return Intl.message('Adidas', name: 'Adidas', desc: '', args: []);
  }

  /// `Select Colors`
  String get SelectColors {
    return Intl.message(
      'Select Colors',
      name: 'SelectColors',
      desc: '',
      args: [],
    );
  }

  /// `Select Unit`
  String get SelectUnit {
    return Intl.message('Select Unit', name: 'SelectUnit', desc: '', args: []);
  }

  /// `Pcs`
  String get pcs {
    return Intl.message('Pcs', name: 'pcs', desc: '', args: []);
  }

  /// `Select Sizes`
  String get SelectSize {
    return Intl.message('Select Sizes', name: 'SelectSize', desc: '', args: []);
  }

  /// `Product SKU`
  String get ProductSKU {
    return Intl.message('Product SKU', name: 'ProductSKU', desc: '', args: []);
  }

  /// `Generate Code`
  String get GenerateCode {
    return Intl.message(
      'Generate Code',
      name: 'GenerateCode',
      desc: '',
      args: [],
    );
  }

  /// `This field is required.`
  String get thisfieldisrequired {
    return Intl.message(
      'This field is required.',
      name: 'thisfieldisrequired',
      desc: '',
      args: [],
    );
  }

  /// `Thumbnail image`
  String get Thumbnailimage {
    return Intl.message(
      'Thumbnail image',
      name: 'Thumbnailimage',
      desc: '',
      args: [],
    );
  }

  /// `Additional Thumbnail`
  String get AdditionalThumbnail {
    return Intl.message(
      'Additional Thumbnail',
      name: 'AdditionalThumbnail',
      desc: '',
      args: [],
    );
  }

  /// `Please upload thumbnail image`
  String get Pleaseuploadthumbnailimage {
    return Intl.message(
      'Please upload thumbnail image',
      name: 'Pleaseuploadthumbnailimage',
      desc: '',
      args: [],
    );
  }
}

class AppLocalizationDelegate extends LocalizationsDelegate<S> {
  const AppLocalizationDelegate();

  List<Locale> get supportedLocales {
    return const <Locale>[
      Locale.fromSubtags(languageCode: 'en'),
      Locale.fromSubtags(languageCode: 'ar'),
    ];
  }

  @override
  bool isSupported(Locale locale) => _isSupported(locale);
  @override
  Future<S> load(Locale locale) => S.load(locale);
  @override
  bool shouldReload(AppLocalizationDelegate old) => false;

  bool _isSupported(Locale locale) {
    for (var supportedLocale in supportedLocales) {
      if (supportedLocale.languageCode == locale.languageCode) {
        return true;
      }
    }
    return false;
  }
}
