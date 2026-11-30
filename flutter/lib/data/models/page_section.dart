import 'api_entity.dart';
class PageSection extends ApiEntity { const PageSection(super.data); factory PageSection.fromJson(Map<String,dynamic> json)=>PageSection(Map<String,dynamic>.from(json)); }
