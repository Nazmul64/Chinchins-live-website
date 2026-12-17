import 'package:flutter/material.dart';
import '../services/host_agency_api_service.dart';

/// Host Withdrawal Request & History Screen (Atomic Balance Lock Protected)
class HostWithdrawalScreen extends StatefulWidget {
  final HostAgencyApiService api;
  final double availableBalance;

  const HostWithdrawalScreen({super.key, required this.api, required this.availableBalance});

  @override
  State<HostWithdrawalScreen> createState() => _HostWithdrawalScreenState();
}

class _HostWithdrawalScreenState extends State<HostWithdrawalScreen> {
  final _amountCtrl = TextEditingController();
  final _accountCtrl = TextEditingController();
  final _holderCtrl = TextEditingController();
  String _method = 'bkash';
  List<dynamic> _history = [];
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _loadHistory();
  }

  Future<void> _loadHistory() async {
    try {
      final res = await widget.api.getHostWithdrawals();
      if (mounted) setState(() => _history = ((res['data']?['data']) ?? []) as List);
    } catch (_) {}
  }

  Future<void> _submit() async {
    final amt = double.tryParse(_amountCtrl.text.trim()) ?? 0;
    if (amt <= 0 || _accountCtrl.text.trim().isEmpty || _holderCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please fill all withdrawal fields.')));
      return;
    }
    setState(() => _submitting = true);
    try {
      await widget.api.requestHostWithdrawal(
        amount: amt,
        paymentMethod: _method,
        accountNumber: _accountCtrl.text.trim(),
        accountHolderName: _holderCtrl.text.trim(),
      );
      _amountCtrl.clear();
      await _loadHistory();
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Withdrawal request submitted!')));
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F6FA),
      appBar: AppBar(title: const Text('Host Withdrawal'), backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Available: ৳${widget.availableBalance.toStringAsFixed(2)}',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.green)),
                  const SizedBox(height: 14),
                  DropdownButtonFormField<String>(
                    value: _method,
                    decoration: const InputDecoration(labelText: 'Payment Method', border: OutlineInputBorder()),
                    items: const [
                      DropdownMenuItem(value: 'bkash', child: Text('bKash')),
                      DropdownMenuItem(value: 'nagad', child: Text('Nagad')),
                      DropdownMenuItem(value: 'bank_transfer', child: Text('Bank Transfer')),
                      DropdownMenuItem(value: 'paypal', child: Text('PayPal')),
                    ],
                    onChanged: (v) => setState(() => _method = v ?? 'bkash'),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _amountCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Amount (BDT)', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _accountCtrl,
                    decoration: const InputDecoration(labelText: 'Account Number', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _holderCtrl,
                    decoration: const InputDecoration(labelText: 'Account Holder Name', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF10B981),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: _submitting ? null : _submit,
                      child: _submitting
                          ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Text('Submit Withdrawal Request', style: TextStyle(fontWeight: FontWeight.bold)),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 18),
          const Text('Withdrawal History', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
          const SizedBox(height: 8),
          ..._history.map((w) => Card(
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                child: ListTile(
                  title: Text('৳${w['amount']} via ${(w['payment_method'] ?? '').toString().toUpperCase()}'),
                  subtitle: Text('${w['withdrawal_reference']} · ${w['account_number']}'),
                  trailing: Chip(label: Text((w['status'] ?? 'pending').toString().toUpperCase(), style: const TextStyle(fontSize: 11))),
                ),
              )),
        ],
      ),
    );
  }
}
