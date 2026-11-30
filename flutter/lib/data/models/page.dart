import 'api_entity.dart';
class CmsPage extends ApiEntity { const CmsPage(super.data); factory CmsPage.fromJson(Map<String,dynamic> json)=>CmsPage(Map<String,dynamic>.from(json)); }
