import 'api_entity.dart';
class User extends ApiEntity { const User(super.data); factory User.fromJson(Map<String,dynamic> json)=>User(Map<String,dynamic>.from(json)); }
