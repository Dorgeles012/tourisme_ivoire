import 'api_entity.dart';
class Destination extends ApiEntity { const Destination(super.data); factory Destination.fromJson(Map<String,dynamic> json)=>Destination(Map<String,dynamic>.from(json)); }
