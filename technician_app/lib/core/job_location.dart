import 'package:geolocator/geolocator.dart';

Future<Position> captureJobLocation() async {
  if (!await Geolocator.isLocationServiceEnabled()) {
    throw StateError('Turn on location services to record this job action.');
  }

  var permission = await Geolocator.checkPermission();
  if (permission == LocationPermission.denied) {
    permission = await Geolocator.requestPermission();
  }
  if (permission != LocationPermission.always &&
      permission != LocationPermission.whileInUse) {
    throw StateError('Allow location access in system settings to continue.');
  }

  return Geolocator.getCurrentPosition(
    locationSettings: const LocationSettings(
      accuracy: LocationAccuracy.high,
      timeLimit: Duration(seconds: 15),
    ),
  );
}
