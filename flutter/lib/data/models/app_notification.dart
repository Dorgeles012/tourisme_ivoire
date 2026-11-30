import 'api_entity.dart';
class AppNotification extends ApiEntity { const AppNotification(super.data); factory AppNotification.fromJson(Map<String,dynamic> json)=>AppNotification(Map<String,dynamic>.from(json)); }
