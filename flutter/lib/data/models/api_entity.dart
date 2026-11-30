abstract class ApiEntity {
  final Map<String, dynamic> data;
  const ApiEntity(this.data);
  int? get id => data['id'] is int ? data['id'] as int : int.tryParse('${data['id']}');
  String? operator [](String key) => data[key]?.toString();
  Map<String, dynamic> toJson() => Map<String, dynamic>.from(data);
}
