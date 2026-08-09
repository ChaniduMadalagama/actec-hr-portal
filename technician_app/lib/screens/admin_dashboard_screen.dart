import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/api_service.dart';
import '../core/theme.dart';

class AdminDashboardTab extends StatefulWidget {
  const AdminDashboardTab({super.key});

  @override
  State<AdminDashboardTab> createState() => _AdminDashboardTabState();
}

class _AdminDashboardTabState extends State<AdminDashboardTab> {
  bool _isLoading = true;
  List<dynamic> _technicians = [];

  @override
  void initState() {
    super.initState();
    _fetchTechnicians();
  }

  Future<void> _fetchTechnicians() async {
    setState(() => _isLoading = true);
    try {
      final data = await ApiService.getAdminTechnicians();
      if (mounted) {
        setState(() {
          _technicians = data;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _openMap(double lat, double lng) async {
    final url = Uri.parse('https://www.google.com/maps/search/?api=1&query=$lat,$lng');
    if (await canLaunchUrl(url)) {
      await launchUrl(url);
    } else {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not open maps.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: _fetchTechnicians,
      backgroundColor: AppTheme.surface,
      color: AppTheme.secondaryAccent,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _technicians.length,
        itemBuilder: (context, index) {
          final tech = _technicians[index];
          final bool isOnDuty = tech['currentStatus'] == 'on_duty';
          final lastLat = tech['lastLat'];
          final lastLng = tech['lastLng'];
          final lastUpdated = tech['lastLocationUpdatedAt'];

          return Container(
            margin: const EdgeInsets.only(bottom: 16),
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppTheme.surface.withValues(alpha: 0.6),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: Colors.white10),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(tech['name'] ?? 'Unknown', style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.bold)),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: isOnDuty ? Colors.green.withValues(alpha: 0.2) : Colors.grey.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        isOnDuty ? 'ON DUTY' : 'OFF DUTY',
                        style: TextStyle(color: isOnDuty ? Colors.green : Colors.grey, fontSize: 10, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text('@${tech['username']}', style: const TextStyle(color: AppTheme.textOutline, fontSize: 14)),
                const SizedBox(height: 16),
                const Divider(color: Colors.white10),
                const SizedBox(height: 8),
                if (lastLat != null && lastLng != null) ...[
                  Row(
                    children: [
                      const Icon(Icons.location_on, color: AppTheme.secondaryAccent, size: 16),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text('Last Seen: ${DateTime.parse(lastUpdated).toLocal().toString().split('.')[0]}', style: const TextStyle(color: Colors.white70, fontSize: 13)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: () => _openMap(double.parse(lastLat.toString()), double.parse(lastLng.toString())),
                      icon: const Icon(Icons.map, size: 18),
                      label: const Text('View on Map'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppTheme.secondaryAccent,
                        side: const BorderSide(color: AppTheme.secondaryAccent),
                      ),
                    ),
                  ),
                ] else ...[
                  const Text('No location data available', style: TextStyle(color: Colors.white54, fontSize: 13, fontStyle: FontStyle.italic)),
                ]
              ],
            ),
          );
        },
      ),
    );
  }
}
