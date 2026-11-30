class PaginatedResponse<T> {
  final List<T> items;
  final int total, currentPage, lastPage, perPage;
  const PaginatedResponse({required this.items,required this.total,required this.currentPage,required this.lastPage,required this.perPage});
  factory PaginatedResponse.fromJson(Map<String,dynamic> json,T Function(Map<String,dynamic>) fromJson){final data=json['data'] is List?json['data'] as List:const [];final pagination=(json['meta'] as Map?)?['pagination'] as Map? ?? const {};int n(dynamic v,int d)=>v is int?v:int.tryParse('$v')??d;return PaginatedResponse(items:data.whereType<Map>().map((e)=>fromJson(Map<String,dynamic>.from(e))).toList(),total:n(pagination['total'],data.length),currentPage:n(pagination['current_page'],1),lastPage:n(pagination['last_page'],1),perPage:n(pagination['per_page'],data.length));}
}
