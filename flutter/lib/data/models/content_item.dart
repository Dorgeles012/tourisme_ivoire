class ContentItem {
  final int? id;
  final String type;
  final String title;
  final String slug;
  final String description;
  final String image;
  final String region;
  final Map<String, dynamic> data;

  const ContentItem({
    required this.type,
    required this.title,
    required this.slug,
    required this.description,
    required this.image,
    required this.region,
    required this.data,
    this.id,
  });

  factory ContentItem.fromJson(Map<String, dynamic> json, String type) {
    return ContentItem(
      id: _toInt(json['id']),
      type: type,
      title: (json['name'] ?? json['title'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      description: (json['short_description'] ?? json['excerpt'] ?? json['description'] ?? '').toString(),
      image: (json['image'] ?? json['cover_image'] ?? json['featured_image'] ?? '').toString(),
      region: (json['region_name'] ?? '').toString(),
      data: Map<String, dynamic>.from(json),
    );
  }

  static int? _toInt(dynamic value) => value is int ? value : int.tryParse('$value');
}
