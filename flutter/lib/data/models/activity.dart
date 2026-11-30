import 'api_entity.dart';
class Activity extends ApiEntity { const Activity(super.data); factory Activity.fromJson(Map<String,dynamic> json)=>Activity(Map<String,dynamic>.from(json)); }
