# Chinchins Live (`com.chinchins.chinchins_live`) — Flutter Host & Agency A-to-Z Integration Guide

এই ডিরেক্টরিতে থাকা `lib/host_agency/` ফোল্ডারটি সম্পূর্ণ **Zero-Breaking-Change, Drop-in Flutter Module** হিসেবে তৈরি করা হয়েছে। তোমার বর্তমান Flutter অ্যাপের কোনো কোড বা স্ক্রিন পরিবর্তন না করেই এটি যুক্ত করতে পারবে।

---

## Step 1: ফোল্ডার কপি করো
এই ফোল্ডারটি:
```
docs/flutter_host_agency/lib/host_agency/
```
তোমার Flutter প্রজেক্টের `lib/` ফোল্ডারের ভেতরে কপি করো:
```
<your_flutter_project>/lib/host_agency/
```

## Step 2: `pubspec.yaml` চেক করো
শুধুমাত্র `http` প্যাকেজটি থাকা প্রয়োজন (যা তোমার Chinchins Live অ্যাপে ইতোমধ্যেই আছে):
```yaml
dependencies:
  http: ^1.2.0
```

## Step 3: Profile / Account মেনুতে ২টি বাটন যুক্ত করো (Zero Breaking Change)
তোমার বর্তমান Profile / Account স্ক্রিনের মেনু লিস্টে নিচের ২টি `ListTile` যুক্ত করো:

```dart
import 'package:your_app/host_agency/services/host_agency_api_service.dart';
import 'package:your_app/host_agency/screens/host_center_screen.dart';
import 'package:your_app/host_agency/screens/agency_dashboard_screen.dart';

// Initialize API service with your existing logged-in Sanctum Bearer token:
final hostAgencyApi = HostAgencyApiService(
  baseUrl: 'https://chinchins.live',
  authToken: currentUserToken, // তোমার existing auth token
);

// 1. Host Center Menu Item (Agency Host & Independent Host + Apply as Host)
ListTile(
  leading: const Icon(Icons.mic_rounded, color: Color(0xFF7C3AED)),
  title: const Text('Host Center'),
  subtitle: const Text('Earnings, Live Target, Withdrawals'),
  trailing: const Icon(Icons.chevron_right),
  onTap: () {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => HostCenterScreen(api: hostAgencyApi)),
    );
  },
),

// 2. Agency Center Menu Item (Agency Owner Dashboard & Host Recruitment)
ListTile(
  leading: const Icon(Icons.apartment_rounded, color: Color(0xFFEC4899)),
  title: const Text('Agency Center'),
  subtitle: const Text('Manage Agency Hosts & Commissions'),
  trailing: const Icon(Icons.chevron_right),
  onTap: () {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => AgencyDashboardScreen(api: hostAgencyApi)),
    );
  },
),
```

---

## কী কী স্ক্রিন তৈরি করে দেওয়া হয়েছে?
1. **`HostCenterScreen`** (`host_center_screen.dart`):
   - **Dual Host UI:**
     - `host_type == 'agency'` হলে **My Agency** কার্ড ও `Host % / Agency %` দেখাবে।
     - `host_type == 'independent'` হলে **My Agency** লুকানো থাকবে এবং **Independent Host (Direct · 0% Agency Commission)** ব্যাজ দেখাবে।
   - Today / This Month / Available / Locked Balance।
   - Monthly Live Target Progress Bar।
   - Bonuses Modal ও Digital Agreement Accept ডায়ালগ।
   - Host না হলে সরাসরি **Apply as Host (Agency / Independent)** বাটন।
2. **`HostEarningsAndStatsScreen`** (`host_earnings_and_stats_screen.dart`):
   - Last 7 / 30 Days **Duration data** (Total, Live, Party duration)।
   - **Earnings data** (Gift Coins, Period Earnings, Valid Attendance Days) ও Recent Earnings History।
3. **`HostWithdrawalScreen`** (`host_withdrawal_screen.dart`):
   - bKash / Nagad / Bank Transfer / PayPal উইথড্রয়াল রিকোয়েস্ট ও হিস্টোরি।
4. **`HostApplicationScreen`** (`host_application_screen.dart`):
   - Independent Host (Direct) অথবা Agency Host (Agency Invite Code সহ) আবেদন ফর্ম।
5. **`AgencyDashboardScreen`** (`agency_dashboard_screen.dart`):
   - Host count + **Add host** (Host Recruitment), **Invite Code** + Copy।
   - Available/Locked Commission Balance + **Withdraw**।
   - Last 30 days Host Gift Coins, My Commission, Earning Host NO., Active Hosts (7d), এবং Agency Host List।
