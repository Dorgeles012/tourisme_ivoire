import 'api_entity.dart';
class Media extends ApiEntity { const Media(super.data); factory Media.fromJson(Map<String,dynamic> json)=>Media(Map<String,dynamic>.from(json)); }
