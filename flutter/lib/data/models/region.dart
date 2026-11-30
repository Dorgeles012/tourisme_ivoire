import 'api_entity.dart';
class Region extends ApiEntity { const Region(super.data); factory Region.fromJson(Map<String,dynamic> json)=>Region(Map<String,dynamic>.from(json)); }
