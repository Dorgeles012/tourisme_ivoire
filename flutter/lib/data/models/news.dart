import 'api_entity.dart';
class News extends ApiEntity { const News(super.data); factory News.fromJson(Map<String,dynamic> json)=>News(Map<String,dynamic>.from(json)); }
