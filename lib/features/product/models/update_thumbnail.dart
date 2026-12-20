import 'package:image_picker/image_picker.dart';

class UpdateThumbnail {
  final int? id;
  final String? url;
  final XFile? file;
  UpdateThumbnail({this.id, required this.url, required this.file});
}
