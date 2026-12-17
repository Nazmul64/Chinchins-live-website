// Drop-in Models for Chinchins Live Host & Agency Management System (Dual Host)
// Copy folder `lib/host_agency/` directly into your Flutter project's `lib/` directory.

class HostDashboardModel {
  final bool isHost;
  final int? hostId;
  final String hostCode;
  final String hostType; // 'agency' | 'independent'
  final String accountTypeLabel;
  final bool showMyAgency;
  final String hostStatus;
  final int hostLevel;
  final Map<String, dynamic>? agency;
  final double todayEarnings;
  final double monthEarnings;
  final double totalEarnings;
  final double availableBalance;
  final double pendingBalance;
  final double lockedBalance;
  final double totalWithdrawals;
  final double totalBonuses;
  final String currency;
  final double totalLiveHours;
  final double monthlyLiveHours;
  final double monthlyTargetHours;
  final double targetProgressPct;
  final int totalReceivedGifts;
  final int totalLiveSessions;
  final double hostPercentage;
  final double agencyPercentage;
  final double platformPercentage;
  final Map<String, dynamic>? pendingApplication;

  HostDashboardModel({
    required this.isHost,
    this.hostId,
    this.hostCode = '',
    this.hostType = 'independent',
    this.accountTypeLabel = 'Independent Host',
    this.showMyAgency = false,
    this.hostStatus = 'pending',
    this.hostLevel = 1,
    this.agency,
    this.todayEarnings = 0,
    this.monthEarnings = 0,
    this.totalEarnings = 0,
    this.availableBalance = 0,
    this.pendingBalance = 0,
    this.lockedBalance = 0,
    this.totalWithdrawals = 0,
    this.totalBonuses = 0,
    this.currency = 'BDT',
    this.totalLiveHours = 0,
    this.monthlyLiveHours = 0,
    this.monthlyTargetHours = 60,
    this.targetProgressPct = 0,
    this.totalReceivedGifts = 0,
    this.totalLiveSessions = 0,
    this.hostPercentage = 70,
    this.agencyPercentage = 0,
    this.platformPercentage = 30,
    this.pendingApplication,
  });

  factory HostDashboardModel.fromJson(Map<String, dynamic> json) {
    final isHost = json['is_host'] == true;
    if (!isHost) {
      return HostDashboardModel(
        isHost: false,
        pendingApplication: json['application'] as Map<String, dynamic>?,
      );
    }
    final data = (json['data'] ?? {}) as Map<String, dynamic>;
    final earnings = (data['earnings'] ?? {}) as Map<String, dynamic>;
    final live = (data['live_stats'] ?? {}) as Map<String, dynamic>;
    final comm = (data['commission'] ?? {}) as Map<String, dynamic>;

    return HostDashboardModel(
      isHost: true,
      hostId: data['host_id'] as int?,
      hostCode: (data['host_code'] ?? '').toString(),
      hostType: (data['host_type'] ?? 'independent').toString(),
      accountTypeLabel: (data['account_type_label'] ?? 'Independent Host').toString(),
      showMyAgency: data['show_my_agency'] == true,
      hostStatus: (data['host_status'] ?? 'active').toString(),
      hostLevel: (data['host_level'] ?? 1) as int,
      agency: data['agency'] as Map<String, dynamic>?,
      todayEarnings: _toDouble(earnings['today']),
      monthEarnings: _toDouble(earnings['this_month']),
      totalEarnings: _toDouble(earnings['total_earnings']),
      availableBalance: _toDouble(earnings['available_balance']),
      pendingBalance: _toDouble(earnings['pending_balance']),
      lockedBalance: _toDouble(earnings['locked_balance']),
      totalWithdrawals: _toDouble(earnings['total_withdrawals']),
      totalBonuses: _toDouble(earnings['total_bonuses']),
      currency: (earnings['currency'] ?? 'BDT').toString(),
      totalLiveHours: _toDouble(live['total_live_hours']),
      monthlyLiveHours: _toDouble(live['monthly_live_hours']),
      monthlyTargetHours: _toDouble(live['monthly_target_hours']),
      targetProgressPct: _toDouble(live['target_progress_pct']),
      totalReceivedGifts: _toInt(live['total_received_gifts']),
      totalLiveSessions: _toInt(live['total_live_sessions']),
      hostPercentage: _toDouble(comm['host_percentage']),
      agencyPercentage: _toDouble(comm['agency_percentage']),
      platformPercentage: _toDouble(comm['platform_percentage']),
    );
  }
}

class AgencyDashboardModel {
  final bool isAgency;
  final int? agencyId;
  final String agencyCode;
  final String inviteCode;
  final String name;
  final String logoUrl;
  final String tierLevel;
  final String status;
  final int totalHosts;
  final int activeHosts;
  final int pendingApplications;
  final int earningHosts30d;
  final int activeHosts7d;
  final int last30dHostCoins;
  final double last30dCommission;
  final double availableBalance;
  final double lockedBalance;
  final double totalEarnings;
  final double totalWithdrawals;
  final String currency;
  final Map<String, dynamic>? pendingApplication;

  AgencyDashboardModel({
    required this.isAgency,
    this.agencyId,
    this.agencyCode = '',
    this.inviteCode = '',
    this.name = '',
    this.logoUrl = '',
    this.tierLevel = 'D',
    this.status = 'active',
    this.totalHosts = 0,
    this.activeHosts = 0,
    this.pendingApplications = 0,
    this.earningHosts30d = 0,
    this.activeHosts7d = 0,
    this.last30dHostCoins = 0,
    this.last30dCommission = 0,
    this.availableBalance = 0,
    this.lockedBalance = 0,
    this.totalEarnings = 0,
    this.totalWithdrawals = 0,
    this.currency = 'BDT',
    this.pendingApplication,
  });

  factory AgencyDashboardModel.fromJson(Map<String, dynamic> json) {
    final isAgency = json['is_agency'] == true;
    if (!isAgency) {
      return AgencyDashboardModel(
        isAgency: false,
        pendingApplication: json['application'] as Map<String, dynamic>?,
      );
    }
    final data = (json['data'] ?? {}) as Map<String, dynamic>;
    final wallet = (data['wallet'] ?? {}) as Map<String, dynamic>;

    return AgencyDashboardModel(
      isAgency: true,
      agencyId: data['agency_id'] as int?,
      agencyCode: (data['agency_code'] ?? '').toString(),
      inviteCode: (data['invite_code'] ?? '').toString(),
      name: (data['name'] ?? '').toString(),
      logoUrl: (data['logo_url'] ?? '').toString(),
      tierLevel: (data['tier_level'] ?? 'D').toString(),
      status: (data['status'] ?? 'active').toString(),
      totalHosts: _toInt(data['total_hosts']),
      activeHosts: _toInt(data['active_hosts']),
      pendingApplications: _toInt(data['pending_applications']),
      earningHosts30d: _toInt(data['earning_hosts_30d']),
      activeHosts7d: _toInt(data['active_hosts_7d']),
      last30dHostCoins: _toInt(data['last_30d_host_coins']),
      last30dCommission: _toDouble(data['last_30d_commission']),
      availableBalance: _toDouble(wallet['available_balance']),
      lockedBalance: _toDouble(wallet['locked_balance']),
      totalEarnings: _toDouble(wallet['total_earnings']),
      totalWithdrawals: _toDouble(wallet['total_withdrawals']),
      currency: (wallet['currency'] ?? 'BDT').toString(),
    );
  }
}

double _toDouble(dynamic v) => double.tryParse((v ?? 0).toString()) ?? 0.0;
int _toInt(dynamic v) => int.tryParse((v ?? 0).toString()) ?? 0;
