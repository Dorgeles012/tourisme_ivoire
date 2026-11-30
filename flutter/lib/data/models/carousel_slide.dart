import 'api_entity.dart';
class CarouselSlide extends ApiEntity { const CarouselSlide(super.data); factory CarouselSlide.fromJson(Map<String,dynamic> json)=>CarouselSlide(Map<String,dynamic>.from(json)); }
