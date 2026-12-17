import 'package:flutter/material.dart';
import '../models/host_agency_models.dart';
import '../services/host_agency_api_service.dart';
import 'host_application_screen.dart';
import 'host_earnings_and_stats_screen.dart';
import 'host_withdrawal_screen.dart';

/// Host Center Main Dashboard (Supports Dual Host: Agency Host & Independent Host)
class HostCenterScreen extends StatefulWidget {
  final HostAgencyApiService api;

  const HostCenterScreen({super.key, required this.api});

  @override
  State<HostCenterScreen> createState() => _HostCenterScreenState();
}

class _HostCenterScreenState extends State<HostCenterScreen> {
  HostDashboardModel? _dashboard;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.api.getHostDashboard();
      if (mounted) setState(() => _dashboard = data);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F6FA),
      appBar: AppBar(
        title: const Text('Host Center', style: TextStyle(fontWeight: FontWeight.bold)),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Padding(padding: const EdgeInsets.all(24), child: Text(_error!, textAlign: TextAlign.center)))
              : _dashboard == null || !_dashboard!.isHost
                  ? _buildNotHostView()
                  : _buildDashboardBody(_dashboard!),
    );
  }

  Widget _buildNotHostView() {
    final pending = _dashboard?.pendingApplication;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [Color(0xFF7C3AED), Color(0xFFEC4899)]),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Icon(Icons.mic_rounded, color: Colors.white, size: 52),
            ),
            const SizedBox(height: 20),
            const Text('Become a Chinchins Live Host', style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            const Text(
              'Join via an Official Agency or apply directly as an Independent Host with 0% Agency Commission.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.black54),
            ),
            const SizedBox(height: 20),
            if (pending != null)
              Container(
                padding: const EdgeInsets.all(14),
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(color: Colors.amber.shade50, borderRadius: BorderRadius.circular(12)),
                child: Text(
                  'Application Status: ${(pending['status'] ?? 'pending').toString().toUpperCase()}',
                  style: TextStyle(color: Colors.amber.shade900, fontWeight: FontWeight.bold),
                ),
              ),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF7C3AED),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                onPressed: () async {
                  final submitted = await Navigator.push<bool>(
                    context,
                    MaterialPageRoute(builder: (_) => HostApplicationScreen(api: widget.api)),
                  );
                  if (submitted == true) _load();
                },
                child: const Text('Apply as Host (Agency / Independent)', style: TextStyle(fontWeight: FontWeight.bold)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDashboardBody(HostDashboardModel d) {
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Gradient Balance & Identity Card
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFFD946EF), Color(0xFF7C3AED)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(20),
              boxShadow: [BoxShadow(color: const Color(0xFF7C3AED).withOpacity(0.25), blurRadius: 16, offset: const Offset(0, 8))],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(20)),
                      child: Text(d.accountTypeLabel, style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold)),
                    ),
                    Text('Lv.${d.hostLevel} · ${d.hostCode}', style: const TextStyle(color: Colors.white70, fontSize: 12)),
                  ],
                ),
                const SizedBox(height: 16),
                const Text('Available Balance', style: TextStyle(color: Colors.white70, fontSize: 13)),
                const SizedBox(height: 4),
                Text(
                  '${d.currency} ${d.availableBalance.toStringAsFixed(2)}',
                  style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    _miniStat('Today', '${d.currency} ${d.todayEarnings.toStringAsFixed(1)}'),
                    _miniStat('This Month', '${d.currency} ${d.monthEarnings.toStringAsFixed(1)}'),
                    _miniStat('Locked', '${d.currency} ${d.lockedBalance.toStringAsFixed(1)}'),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),

          // Dual Host: Show My Agency ONLY for Agency Hosts; for Independent Hosts show Direct Badge
          if (d.showMyAgency && d.agency != null)
            Card(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              child: ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFEDE9FE), child: Icon(Icons.apartment, color: Color(0xFF7C3AED))),
                title: Text(d.agency!['name']?.toString() ?? 'My Agency', style: const TextStyle(fontWeight: FontWeight.bold)),
                subtitle: Text('Code: ${d.agency!['agency_code'] ?? ''} · Split: ${d.hostPercentage}% Host / ${d.agencyPercentage}% Agency'),
                trailing: const Icon(Icons.verified, color: Colors.green),
              ),
            )
          else
            Card(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              child: ListTile(
                leading: const CircleAvatar(backgroundColor: Color(0xFFDCFCE7), child: Icon(Icons.verified_user, color: Color(0xFF16A34A))),
                title: const Text('Independent Host (Direct)', style: TextStyle(fontWeight: FontWeight.bold)),
                subtitle: Text('Direct Platform Split: ${d.hostPercentage}% Host · 0% Agency Commission'),
              ),
            ),
          const SizedBox(height: 12),

          // Monthly Target Progress Card
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Monthly Live Target', style: TextStyle(fontWeight: FontWeight.bold)),
                      Text('${d.monthlyLiveHours}h / ${d.monthlyTargetHours}h (${d.targetProgressPct}%)',
                          style: const TextStyle(color: Color(0xFF7C3AED), fontWeight: FontWeight.bold)),
                    ],
                  ),
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: (d.targetProgressPct / 100).clamp(0.0, 1.0),
                      minHeight: 10,
                      backgroundColor: Colors.grey.shade200,
                      valueColor: const AlwaysStoppedAnimation(Color(0xFFEC4899)),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text('Total Live Hours: ${d.totalLiveHours}h · Total Gifts: ${d.totalReceivedGifts} Coins',
                      style: const TextStyle(color: Colors.black54, fontSize: 12)),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Action Grid
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 2.2,
            children: [
              _actionCard(Icons.bar_chart_rounded, 'Earnings & Stats', const Color(0xFF7C3AED), () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => HostEarningsAndStatsScreen(api: widget.api)));
              }),
              _actionCard(Icons.account_balance_wallet, 'Withdraw', const Color(0xFF10B981), () async {
                await Navigator.push(context, MaterialPageRoute(builder: (_) => HostWithdrawalScreen(api: widget.api, availableBalance: d.availableBalance)));
                _load();
              }),
              _actionCard(Icons.card_giftcard, 'Bonuses (${d.totalBonuses.toStringAsFixed(0)})', const Color(0xFFF59E0B), () {
                _showBonusesSheet();
              }),
              _actionCard(Icons.description_outlined, 'Host Agreement', const Color(0xFF3B82F6), () {
                _showAgreementDialog();
              }),
            ],
          ),
        ],
      ),
    );
  }

  Widget _miniStat(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(color: Colors.white70, fontSize: 11)),
        Text(value, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
      ],
    );
  }

  Widget _actionCard(IconData icon, String title, Color color, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
        child: Row(
          children: [
            CircleAvatar(backgroundColor: color.withOpacity(0.12), child: Icon(icon, color: color, size: 20)),
            const SizedBox(width: 10),
            Expanded(child: Text(title, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13))),
          ],
        ),
      ),
    );
  }

  Future<void> _showBonusesSheet() async {
    try {
      final res = await widget.api.getHostBonuses();
      final items = ((res['data']?['data']) ?? []) as List;
      if (!mounted) return;
      showModalBottomSheet(
        context: context,
        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
        builder: (_) => ListView(
          padding: const EdgeInsets.all(20),
          children: [
            const Text('Host Bonuses & Incentives', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 12),
            if (items.isEmpty) const Text('No bonuses awarded yet.', style: TextStyle(color: Colors.black54)),
            ...items.map((b) => ListTile(
                  title: Text(b['title']?.toString() ?? 'Bonus'),
                  subtitle: Text('${b['bonus_type']} · ${b['status']}'),
                  trailing: Text('৳${b['bonus_amount']}', style: const TextStyle(fontWeight: FontWeight.bold, color: Colors.green)),
                )),
          ],
        ),
      );
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _showAgreementDialog() async {
    try {
      final res = await widget.api.getHostAgreement();
      final ag = res['agreement'] as Map<String, dynamic>?;
      final accepted = res['accepted'] == true;
      if (!mounted || ag == null) return;
      showDialog(
        context: context,
        builder: (_) => AlertDialog(
          title: Text('${ag['title']} (v${ag['version']})'),
          content: SingleChildScrollView(child: Text(ag['content']?.toString() ?? '')),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context), child: const Text('Close')),
            if (!accepted)
              ElevatedButton(
                onPressed: () async {
                  await widget.api.acceptHostAgreement(ag['id'] as int);
                  if (mounted) {
                    Navigator.pop(context);
                    ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Agreement accepted!')));
                  }
                },
                child: const Text('Accept Agreement'),
              ),
          ],
        ),
      );
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }
}
