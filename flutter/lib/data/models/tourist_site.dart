import 'api_entity.dart';
class TouristSite extends ApiEntity { const TouristSite(super.data); factory TouristSite.fromJson(Map<String,dynamic> json)=>TouristSite(Map<String,dynamic>.from(json)); }
