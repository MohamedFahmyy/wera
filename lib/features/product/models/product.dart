class Product {
  final int id;
  final String? name;
  final String? thumbnail;
  final double? price;
  final double? discountPrice;
  final int? quantity;
  final String? brand;
  final bool isActive;

  Product({
    required this.id,
    this.name,
    this.thumbnail,
    this.price,
    this.discountPrice,
    this.quantity,
    this.brand,
    required this.isActive,
  });

  factory Product.fromMap(Map<String, dynamic> json) => Product(
    id: json["id"],
    name: json["name"] as String?,
    thumbnail: json["thumbnail"] as String?,
    price: json["price"] as double?,
    discountPrice: json["discount_price"] as double?,
    quantity: json["quantity"] as int?,
    brand: json["brand"] as String?,
    isActive: json["is_active"] as bool,
  );

  Map<String, dynamic> toMap() => {
    "id": id,
    "name": name,
    "thumbnail": thumbnail,
    "price": price,
    "discount_price": discountPrice,
    "quantity": quantity,
    "brand": brand,
    "is_active": isActive,
  };
}
