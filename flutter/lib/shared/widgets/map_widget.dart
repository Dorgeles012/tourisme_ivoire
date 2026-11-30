import 'package:material_ui/material_ui.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';

class MapWidget extends StatelessWidget {
  final double latitude;
  final double longitude;
  final String title;
  const MapWidget({
    super.key,
    required this.latitude,
    required this.longitude,
    this.title = 'Lieu touristique',
  });
  @override
  Widget build(BuildContext context) {
    final position = LatLng(latitude, longitude);
    return GoogleMap(
      initialCameraPosition: CameraPosition(target: position, zoom: 13),
      markers: {
        Marker(
          markerId: const MarkerId('content'),
          position: position,
          infoWindow: InfoWindow(title: title),
        ),
      },
      myLocationButtonEnabled: false,
      zoomControlsEnabled: true,
    );
  }
}
