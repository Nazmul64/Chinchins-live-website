import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../models/host_agency_models.dart';
import '../services/host_agency_api_service.dart';

/// Agency Owner Dashboard Screen (Matches Chinchins Live Agency System UI)
class AgencyDashboardScreen extends StatefulWidget {
  final HostAgencyApiService api;

  const AgencyDashboardScreen({super.key, required this.api});

  @override
  State<AgencyDashboardScreen> createState() => _AgencyDashboardScreenState();
}

class _AgencyDashboardScreenState extends State<AgencyDashboardScreen> {
  AgencyDashboardModel? _dashboard;
  List<dynamic> _hosts = [];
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
      final d = await widget.api.getAgencyDashboard();
      List<dynamic> hosts = [];
      if (d.isAgency) {
        final hRes = await widget.api.getAgencyHosts();
        hosts = ((hRes['data']?['data']) ?? []) as List;
      }
      if (mounted) {
        setState(() {
          _dashboard = d;
          _hosts = hosts;
        });
      }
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
        title: const Text('Agent', style: TextStyle(fontWeight: FontWeight.bold)),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        actions: [IconButton(icon: const Icon(Icons.refresh), onPressed: _load)],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Padding(padding: const EdgeInsets.all(24), child: Text(_error!, textAlign: TextAlign.center)))
              : (_dashboard == null || !_dashboard!.isAgency)
                  ? _buildApplyAgencyView()
                  : _buildAgencyBody(_dashboard!),
    );
  }

  Widget _buildApplyAgencyView() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.apartment_rounded, size: 64, color: Color(0xFF7C3AED)),
            const SizedBox(height: 16),
            const Text('Become an Official Agency Owner', style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            const Text('Recruit hosts, track live performance, and earn automated agency commissions.', textAlign: TextAlign.center, style: TextStyle(color: Colors.black54)),
            const SizedBox(height: 20),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF7C3AED), foregroundColor: Colors.white),
              onPressed: _showApplyAgencyDialog,
              child: const Text('Apply for Official Agency'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAgencyBody(AgencyDashboardModel d) {
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Top Card: Host Count + Add Host | Invite Code + Copy Invite
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 18, horizontal: 12),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      children: [
                        Text('${d.totalHosts}', style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
                        const Text('Host', style: TextStyle(color: Colors.black54)),
                        const SizedBox(height: 8),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFF472B6),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                          ),
                          onPressed: _showRecruitHostDialog,
                          child: const Text('Add host'),
                        ),
                      ],
                    ),
                  ),
                  Container(width: 1, height: 70, color: Colors.grey.shade200),
                  Expanded(
                    child: Column(
                      children: [
                        Text(d.inviteCode, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                        const Text('Invite Code', style: TextStyle(color: Colors.black54)),
                        const SizedBox(height: 8),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF4ADE80),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                          ),
                          onPressed: () {
                            Clipboard.setData(ClipboardData(text: d.inviteCode));
                            ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Copied Invite Code: ${d.inviteCode}')));
                          },
                          child: const Text('Copy invite'),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Balance & Withdraw Card
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${d.currency} ${d.availableBalance.toStringAsFixed(2)}',
                          style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: Color(0xFF7C3AED))),
                      Text('Available Balance · Locked: ${d.lockedBalance.toStringAsFixed(2)}', style: const TextStyle(color: Colors.black54, fontSize: 12)),
                    ],
                  ),
                  ElevatedButton(
                    style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF10B981), foregroundColor: Colors.white),
                    onPressed: _showAgencyWithdrawDialog,
                    child: const Text('Withdraw'),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Recent 30 Days Earnings & Tier Progress Card
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('The earnings in recent 30 days (${d.name} · Tier ${d.tierLevel})', style: const TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 12),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: const LinearProgressIndicator(
                      value: 0.4,
                      minHeight: 8,
                      backgroundColor: Color(0xFFF3E8FF),
                      valueColor: AlwaysStoppedAnimation(Color(0xFFEC4899)),
                    ),
                  ),
                  const Divider(height: 24),
                  _statRow('Host gift coins (30d)', '${d.last30dHostCoins} Coins'),
                  _statRow('My commission (30d)', '${d.currency} ${d.last30dCommission.toStringAsFixed(2)}'),
                  _statRow('Earning host NO.', '${d.earningHosts30d}'),
                  _statRow('Active hosts (Last 7 days)', '${d.activeHosts7d}'),
                  _statRow('Pending Host Applications', '${d.pendingApplications}'),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),

          const Text('My Agency Hosts', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
          const SizedBox(height: 8),
          if (_hosts.isEmpty)
            const Card(child: Padding(padding: EdgeInsets.all(20), child: Text('No hosts in your agency yet.', textAlign: TextAlign.center))),
          ..._hosts.map((h) => Card(
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                child: ListTile(
                  leading: const CircleAvatar(child: Icon(Icons.person)),
                  title: Text((h['user']?['display_name'] ?? h['host_code']).toString(), style: const TextStyle(fontWeight: FontWeight.bold)),
                  subtitle: Text('${h['host_code']} · ${h['total_live_hours'] ?? 0}h live'),
                  trailing: Text('৳${h['total_earned'] ?? 0}', style: const TextStyle(color: Colors.green, fontWeight: FontWeight.bold)),
                ),
              )),
        ],
      ),
    );
  }

  Widget _statRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: Colors.black54)),
          Text(value, style: const TextStyle(fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Future<void> _showRecruitHostDialog() async {
    final uidCtrl = TextEditingController();
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();

    await showDialog(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Add / Recruit Host'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: uidCtrl, decoration: const InputDecoration(labelText: 'User Account ID *')),
            TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Host Full Name *')),
            TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          ElevatedButton(
            onPressed: () async {
              try {
                await widget.api.recruitAgencyHost(
                  userId: uidCtrl.text.trim(),
                  fullName: nameCtrl.text.trim(),
                  phone: phoneCtrl.text.trim(),
                );
                if (mounted) {
                  Navigator.pop(context);
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Submitted for Admin approval!')));
                  _load();
                }
              } catch (e) {
                if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
              }
            },
            child: const Text('Submit'),
          ),
        ],
      ),
    );
  }

  Future<void> _showAgencyWithdrawDialog() async {
    final amtCtrl = TextEditingController();
    final accCtrl = TextEditingController();
    final holderCtrl = TextEditingController();
    String method = 'bkash';

    await showDialog(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Agency Withdrawal'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: amtCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Amount (BDT) *')),
            TextField(controller: accCtrl, decoration: const InputDecoration(labelText: 'bKash / Nagad / Bank No *')),
            TextField(controller: holderCtrl, decoration: const InputDecoration(labelText: 'Account Holder Name *')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          ElevatedButton(
            onPressed: () async {
              try {
                await widget.api.requestAgencyWithdrawal(
                  amount: double.tryParse(amtCtrl.text.trim()) ?? 0,
                  paymentMethod: method,
                  accountNumber: accCtrl.text.trim(),
                  accountHolderName: holderCtrl.text.trim(),
                );
                if (mounted) {
                  Navigator.pop(context);
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Agency withdrawal submitted!')));
                  _load();
                }
              } catch (e) {
                if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
              }
            },
            child: const Text('Request Payout'),
          ),
        ],
      ),
    );
  }

  Future<void> _showApplyAgencyDialog() async {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    await showDialog(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Apply for Agency'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Agency Name *')),
            TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone Number *')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          ElevatedButton(
            onPressed: () async {
              try {
                await widget.api.applyAsAgency(agencyName: nameCtrl.text.trim(), phone: phoneCtrl.text.trim());
                if (mounted) {
                  Navigator.pop(context);
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Agency application submitted!')));
                  _load();
                }
              } catch (e) {
                if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
              }
            },
            child: const Text('Submit'),
          ),
        ],
      ),
    );
  }
}
