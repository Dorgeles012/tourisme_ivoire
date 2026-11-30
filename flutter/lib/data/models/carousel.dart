import 'api_entity.dart';
class Carousel extends ApiEntity { const Carousel(super.data); factory Carousel.fromJson(Map<String,dynamic> json)=>Carousel(Map<String,dynamic>.from(json)); }
