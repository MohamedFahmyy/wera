import 'dart:convert';

class ProductMetadata {
  final List<Category> category;
  final List<Size> size;
  final List<Color> color;
  final List<Brand> brand;
  final List<Unit> unit;
  ProductMetadata({
    required this.category,
    required this.size,
    required this.color,
    required this.brand,
    required this.unit,
  });

  Map<String, dynamic> toMap() {
    return <String, dynamic>{
      'category': category.map((x) => x.toMap()).toList(),
      'size': size.map((x) => x.toMap()).toList(),
      'color': color.map((x) => x.toMap()).toList(),
      'brand': brand.map((x) => x.toMap()).toList(),
      'unit': unit.map((x) => x.toMap()).toList(),
    };
  }

  factory ProductMetadata.fromMap(Map<String, dynamic> map) {
    return ProductMetadata(
      category: List<Category>.from(
        (map['categories'] as List<dynamic>).map<Category>(
          (x) => Category.fromMap(x as Map<String, dynamic>),
        ),
      ),
      size: List<Size>.from(
        (map['sizes'] as List<dynamic>).map<Size>(
          (x) => Size.fromMap(x as Map<String, dynamic>),
        ),
      ),
      color: List<Color>.from(
        (map['colors'] as List<dynamic>).map<Color>(
          (x) => Color.fromMap(x as Map<String, dynamic>),
        ),
      ),
      brand: List<Brand>.from(
        (map['brands'] as List<dynamic>).map<Brand>(
          (x) => Brand.fromMap(x as Map<String, dynamic>),
        ),
      ),
      unit: List<Unit>.from(
        (map['units'] as List<dynamic>).map<Unit>(
          (x) => Unit.fromMap(x as Map<String, dynamic>),
        ),
      ),
    );
  }

  String toJson() => json.encode(toMap());

  factory ProductMetadata.fromJson(String source) =>
      ProductMetadata.fromMap(json.decode(source) as Map<String, dynamic>);

  factory ProductMetadata.empty() =>
      ProductMetadata(category: [], size: [], color: [], brand: [], unit: []);
}

class Category {
  final int id;
  final String name;
  Category({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory Category.fromMap(Map<String, dynamic> map) {
    return Category(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory Category.fromJson(String source) =>
      Category.fromMap(json.decode(source) as Map<String, dynamic>);
}

class SubCategory {
  final int id;
  final String name;
  SubCategory({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory SubCategory.fromMap(Map<String, dynamic> map) {
    return SubCategory(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory SubCategory.fromJson(String source) =>
      SubCategory.fromMap(json.decode(source) as Map<String, dynamic>);
}

class Size {
  final int id;
  final String name;
  Size({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory Size.fromMap(Map<String, dynamic> map) {
    return Size(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory Size.fromJson(String source) =>
      Size.fromMap(json.decode(source) as Map<String, dynamic>);
}

class Color {
  final int id;
  final String name;
  Color({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory Color.fromMap(Map<String, dynamic> map) {
    return Color(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory Color.fromJson(String source) =>
      Color.fromMap(json.decode(source) as Map<String, dynamic>);
}

class Brand {
  final int id;
  final String name;
  Brand({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory Brand.fromMap(Map<String, dynamic> map) {
    return Brand(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory Brand.fromJson(String source) =>
      Brand.fromMap(json.decode(source) as Map<String, dynamic>);
}

class Unit {
  final int id;
  final String name;
  Unit({required this.id, required this.name});

  Map<String, dynamic> toMap() {
    return <String, dynamic>{'id': id, 'name': name};
  }

  factory Unit.fromMap(Map<String, dynamic> map) {
    return Unit(id: map['id'] as int, name: map['name'] as String);
  }

  String toJson() => json.encode(toMap());

  factory Unit.fromJson(String source) =>
      Unit.fromMap(json.decode(source) as Map<String, dynamic>);
}
