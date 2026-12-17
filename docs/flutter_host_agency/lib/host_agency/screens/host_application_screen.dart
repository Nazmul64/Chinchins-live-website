import 'package:flutter/material.dart';
import '../services/host_agency_api_service.dart';

/// Apply as Agency Host (with Agency Invite Code) OR Independent Host (Direct Admin)
class HostApplicationScreen extends StatefulWidget {
  final HostAgencyApiService api;

  const HostApplicationScreen({super.key, required this.api});

  @override
  State<HostApplicationScreen> createState() => _HostApplicationScreenState();
}

class _HostApplicationScreenState extends State<HostApplicationScreen> {
  String _hostType = 'independent';
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _inviteCtrl = TextEditingController();
  final _noteCtrl = TextEditingController();
  bool _submitting = false;

  Future<void> _submit() async {
    if (_nameCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Full Name is required.')));
      return;
    }
    if (_hostType == 'agency' && _inviteCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Agency Invite Code is required for Agency Host.')));
      return;
    }
    setState(() => _submitting = true);
    try {
      await widget.api.applyAsHost(
        hostType: _hostType,
        fullName: _nameCtrl.text.trim(),
        phone: _phoneCtrl.text.trim(),
        inviteCode: _hostType == 'agency' ? _inviteCtrl.text.trim() : null,
        applicationNote: _noteCtrl.text.trim(),
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Application submitted! Pending Admin approval.')));
        Navigator.pop(context, true);
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Host Application'), backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text('Select Host Type', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
          const SizedBox(height: 8),
          RadioListTile<String>(
            value: 'independent',
            groupValue: _hostType,
            title: const Text('Independent Host (Direct)'),
            subtitle: const Text('Work directly under Chinchins Live · 0% Agency Commission'),
            onChanged: (v) => setState(() => _hostType = v!),
          ),
          RadioListTile<String>(
            value: 'agency',
            groupValue: _hostType,
            title: const Text('Agency Host'),
            subtitle: const Text('Join an Official Chinchins Live Agency using an Invite Code'),
            onChanged: (v) => setState(() => _hostType = v!),
          ),
          const SizedBox(height: 12),
          if (_hostType == 'agency') ...[
            TextField(
              controller: _inviteCtrl,
              decoration: const InputDecoration(labelText: 'Agency Invite Code (e.g. AG-XXXXXX) *', border: OutlineInputBorder()),
            ),
            const SizedBox(height: 12),
          ],
          TextField(controller: _nameCtrl, decoration: const InputDecoration(labelText: 'Full Name *', border: OutlineInputBorder())),
          const SizedBox(height: 12),
          TextField(controller: _phoneCtrl, decoration: const InputDecoration(labelText: 'Phone Number', border: OutlineInputBorder())),
          const SizedBox(height: 12),
          TextField(controller: _noteCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'About You / Experience', border: OutlineInputBorder())),
          const SizedBox(height: 20),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF7C3AED),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            onPressed: _submitting ? null : _submit,
            child: _submitting
                ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                : const Text('Submit Application', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }
}
