import 'api_entity.dart';
class Event extends ApiEntity { const Event(super.data); factory Event.fromJson(Map<String,dynamic> json)=>Event(Map<String,dynamic>.from(json)); }
