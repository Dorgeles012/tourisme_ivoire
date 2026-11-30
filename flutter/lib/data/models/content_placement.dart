import 'api_entity.dart';
class ContentPlacement extends ApiEntity { const ContentPlacement(super.data); factory ContentPlacement.fromJson(Map<String,dynamic> json)=>ContentPlacement(Map<String,dynamic>.from(json)); }
