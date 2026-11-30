import 'api_entity.dart';
class Gallery extends ApiEntity { const Gallery(super.data); factory Gallery.fromJson(Map<String,dynamic> json)=>Gallery(Map<String,dynamic>.from(json)); }
