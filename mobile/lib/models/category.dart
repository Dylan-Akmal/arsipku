class DocCategory {
  final int id;
  final String name;
  final String? icon;
  final bool isDefault;

  DocCategory({required this.id, required this.name, this.icon, required this.isDefault});

  factory DocCategory.fromJson(Map<String, dynamic> json) {
    return DocCategory(
      id: json['id'],
      name: json['name'],
      icon: json['icon'],
      isDefault: json['is_default'] ?? false,
    );
  }
}