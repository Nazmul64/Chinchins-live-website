import 'package:flutter/material.dart';
import '../services/host_agency_api_service.dart';

/// Earning Details & Duration Data Screen (Matches Last 30 Days UI)
class HostEarningsAndStatsScreen extends StatefulWidget {
  final HostAgencyApiService api;

  const HostEarningsAndStatsScreen({super.key, required this.api});

  @override
  State<HostEarningsAndStatsScreen> createState() => _HostEarningsAndStatsScreenState();
}

class _HostEarningsAndStatsScreenState extends State<HostEarningsAndStatsScreen> {
  Map<String, dynamic>? _stats;
  List<dynamic> _earnings = [];
  bool _loading = true;
  int _days = 30;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final s = await widget.api.getHostLiveStatistics(days: _days);
      final e = await widget.api.getHostEarnings();
      if (mounted) {
        setState(() {
          _stats = s['data'] as Map<String, dynamic>?;
          _earnings = ((e['data']?['data']) ?? []) as List;
        });
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _fmtDuration(int seconds) {
    final h = (seconds ~/ 3600).toString().padLeft(2, '0');
    final m = ((seconds % 3600) ~/ 60).toString().padLeft(2, '0');
    final s = (seconds % 60).toString().padLeft(2, '0');
    return '$h:$m:$s';
  }

  @override
  Widget build(BuildContext context) {
    final liveSec = (_stats?['period_live_seconds'] ?? 0) as int;
    final partySec = (_stats?['period_party_seconds'] ?? 0) as int;
    final totalSec = liveSec + partySec;

    return Scaffold(
      backgroundColor: const Color(0xFFF5F6FA),
      appBar: AppBar(
        title: Text('Earning details of Last $_days days'),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        actions: [
          DropdownButton<int>(
            value: _days,
            underline: const SizedBox(),
            items: const [
              DropdownMenuItem(value: 7, child: Text('7 Days')),
              DropdownMenuItem(value: 30, child: Text('30 Days')),
            ],
            onChanged: (v) {
              if (v != null) {
                _days = v;
                _load();
              }
            },
          ),
          const SizedBox(width: 12),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                // Duration Data Card
                Card(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Duration data', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                        const Divider(height: 24),
                        _row('Total duration', _fmtDuration(totalSec)),
                        _row('Live duration', _fmtDuration(liveSec)),
                        _row('Party duration', _fmtDuration(partySec)),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                // Earnings Data Card
                Card(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Earnings data', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                        const Divider(height: 24),
                        _row('Total Gift Coins', '${_stats?['period_gifts_coins'] ?? 0}'),
                        _row('Period Earnings', '৳${(_stats?['period_earnings'] ?? 0)}'),
                        _row('Valid Attendance Days', '${_stats?['attendance_days_met'] ?? 0} days'),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                const Text('Recent Earnings History', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                const SizedBox(height: 8),
                ..._earnings.map((item) => Card(
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      child: ListTile(
                        title: Text('${item['gross_coins']} Coins (${item['host_percentage_snapshot']}% share)'),
                        subtitle: Text('${item['earning_reference']} · ${item['host_type_snapshot']}'),
                        trailing: Text('+৳${item['host_amount']}', style: const TextStyle(color: Colors.green, fontWeight: FontWeight.bold)),
                      ),
                    )),
              ],
            ),
    );
  }

  Widget _row(String k, String v) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(k, style: const TextStyle(color: Colors.black54)),
          Text(v, style: const TextStyle(fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}
