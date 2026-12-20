// // ignore_for_file: public_member_api_docs, sort_constructors_first
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:ready_ecommerce/models/eCommerce/shop/shop.dart';

// class ShopCardCircle extends StatelessWidget {
//   final Shop shop;
//   final VoidCallback callback;
//   const ShopCardCircle({
//     super.key,
//     required this.shop,
//     required this.callback,
//   });

//   @override
//   Widget build(BuildContext context) {
//     return Column(
//       mainAxisSize: MainAxisSize.min,
//       children: [
//         Material(
//           //shape: const CircleBorder(),
//           child: InkWell(
//             onTap: callback,
//             borderRadius: BorderRadius.circular(100.r),
//             child: Container(
//               decoration: BoxDecoration(

//                 shape: BoxShape.circle,
//                 image: DecorationImage(
//                     image: CachedNetworkImageProvider(
//                       shop.logo,
//                     ),
//                     fit: BoxFit.contain),
//               ),
//               height: 40.h,
//               width: 40.w,
//             ),
//           ),
//         ),
//         SizedBox(height: 8.h),
//         Text(
//           shop.name,
//           style: TextStyle(
//               fontSize: 12.sp,
//               fontWeight: FontWeight.bold,
//               color: Color(0xff06161C)),
//           textAlign: TextAlign.center,
//           overflow: TextOverflow.ellipsis,
//           maxLines: 1,
//         ),
//       ],
//     );
//   }
// }

class ShopCardCircle extends StatelessWidget {
  final Shop shop;
  final VoidCallback callback;

  const ShopCardCircle({
    super.key,
    required this.shop,
    required this.callback,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: callback,
      child: Container(
        height: 84.h,
        width: 124.w,
        padding: EdgeInsets.symmetric(vertical: 12.h),
        decoration: BoxDecoration(
          color: const Color(0xFFFFFFFF),
          borderRadius: BorderRadius.circular(12.r),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Material(
              color: Colors.transparent,
              child: Container(
                height: 40.h,
                width: 40.w,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  image: DecorationImage(
                    image: CachedNetworkImageProvider(shop.logo),
                    fit: BoxFit.contain,
                  ),
                ),
              ),
            ),
            SizedBox(height: 12.h),
            Text(
              shop.name,
              style: TextStyle(
                fontSize: 12.sp,
                fontWeight: FontWeight.bold,
                color: const Color(0xff06161C),
              ),
              textAlign: TextAlign.center,
              overflow: TextOverflow.ellipsis,
              maxLines: 1,
            ),
          ],
        ),
      ),
    );
  }
}
