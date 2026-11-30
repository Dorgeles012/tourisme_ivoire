import 'api_entity.dart';
class Category extends ApiEntity { const Category(super.data); factory Category.fromJson(Map<String,dynamic> json)=>Category(Map<String,dynamic>.from(json)); }
