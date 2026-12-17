import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/host_agency_models.dart';

/// Complete REST API Client for Chinchins Live Host & Agency Management (/api/v1/*)
class HostAgencyApiService {
  final String baseUrl; // e.g. 'https://chinchins.live'
  final String authToken;

  HostAgencyApiService({
    required this.baseUrl,
    required this.authToken,
  });

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Authorization': 'Bearer $authToken',
      };

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final cleanBase = baseUrl.endsWith('/') ? baseUrl.substring(0, baseUrl.length - 1) : baseUrl;
    return Uri.parse('$cleanBase/api/v1$path').replace(
      queryParameters: query?.map((k, v) => MapEntry(k, v.toString())),
    );
  }

  Map<String, dynamic> _decode(http.Response res) {
    final body = jsonDecode(res.body) as Map<String, dynamic>;
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return body;
    }
    throw Exception(body['message'] ?? 'Request failed (${res.statusCode})');
  }

  // ==================== HOST CENTER APIs ====================

  Future<HostDashboardModel> getHostDashboard() async {
    final res = await http.get(_uri('/host/dashboard'), headers: _headers);
    return HostDashboardModel.fromJson(_decode(res));
  }

  Future<Map<String, dynamic>> getHostAgency() async {
    final res = await http.get(_uri('/host/agency'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostEarnings({int page = 1}) async {
    final res = await http.get(_uri('/host/earnings', {'page': page}), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostTransactions({int page = 1}) async {
    final res = await http.get(_uri('/host/transactions', {'page': page}), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostLiveStatistics({int days = 30}) async {
    final res = await http.get(_uri('/host/live-statistics', {'days': days}), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostMonthlyTarget() async {
    final res = await http.get(_uri('/host/monthly-target'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostBonuses() async {
    final res = await http.get(_uri('/host/bonuses'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostWithdrawals() async {
    final res = await http.get(_uri('/host/withdrawals'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestHostWithdrawal({
    required double amount,
    required String paymentMethod,
    required String accountNumber,
    required String accountHolderName,
    String? requestNote,
  }) async {
    final res = await http.post(
      _uri('/host/withdrawals'),
      headers: _headers,
      body: jsonEncode({
        'amount': amount,
        'payment_method': paymentMethod,
        'account_number': accountNumber,
        'account_holder_name': accountHolderName,
        'request_note': requestNote,
      }),
    );
    return _decode(res);
  }

  Future<Map<String, dynamic>> applyAsHost({
    required String hostType, // 'independent' | 'agency'
    required String fullName,
    String? inviteCode,
    String? phone,
    String? country,
    String? applicationNote,
  }) async {
    final res = await http.post(
      _uri('/host/apply'),
      headers: _headers,
      body: jsonEncode({
        'host_type': hostType,
        'invite_code': hostType == 'agency' ? inviteCode : null,
        'full_name': fullName,
        'phone': phone,
        'country': country,
        'application_note': applicationNote,
      }),
    );
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestHostTransfer({
    required String newHostType, // 'agency' | 'independent'
    int? newAgencyId,
    String? reason,
  }) async {
    final res = await http.post(
      _uri('/host/transfer-request'),
      headers: _headers,
      body: jsonEncode({
        'new_host_type': newHostType,
        'new_agency_id': newHostType == 'agency' ? newAgencyId : null,
        'reason': reason,
      }),
    );
    return _decode(res);
  }

  Future<Map<String, dynamic>> getHostAgreement() async {
    final res = await http.get(_uri('/host/agreement'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> acceptHostAgreement(int agreementId) async {
    final res = await http.post(
      _uri('/host/agreement/accept'),
      headers: _headers,
      body: jsonEncode({'agreement_id': agreementId}),
    );
    return _decode(res);
  }

  // ==================== AGENCY OWNER APIs ====================

  Future<AgencyDashboardModel> getAgencyDashboard() async {
    final res = await http.get(_uri('/agency/dashboard'), headers: _headers);
    return AgencyDashboardModel.fromJson(_decode(res));
  }

  Future<Map<String, dynamic>> applyAsAgency({
    required String agencyName,
    required String phone,
    String? email,
    String? country,
    String? description,
  }) async {
    final res = await http.post(
      _uri('/agency/apply'),
      headers: _headers,
      body: jsonEncode({
        'agency_name': agencyName,
        'phone': phone,
        'email': email,
        'country': country,
        'description': description,
      }),
    );
    return _decode(res);
  }

  Future<Map<String, dynamic>> getAgencyHosts({int page = 1}) async {
    final res = await http.get(_uri('/agency/hosts', {'page': page}), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> recruitAgencyHost({
    required String userId,
    required String fullName,
    String? phone,
    String? note,
  }) async {
    final res = await http.post(
      _uri('/agency/hosts/apply'),
      headers: _headers,
      body: jsonEncode({
        'user_id': userId,
        'full_name': fullName,
        'phone': phone,
        'application_note': note,
      }),
    );
    return _decode(res);
  }

  Future<Map<String, dynamic>> getAgencyPerformance() async {
    final res = await http.get(_uri('/agency/performance'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> getAgencyWithdrawals() async {
    final res = await http.get(_uri('/agency/withdrawals'), headers: _headers);
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestAgencyWithdrawal({
    required double amount,
    required String paymentMethod,
    required String accountNumber,
    required String accountHolderName,
    String? requestNote,
  }) async {
    final res = await http.post(
      _uri('/agency/withdrawals'),
      headers: _headers,
      body: jsonEncode({
        'amount': amount,
        'payment_method': paymentMethod,
        'account_number': accountNumber,
        'account_holder_name': accountHolderName,
        'request_note': requestNote,
      }),
    );
    return _decode(res);
  }
}
