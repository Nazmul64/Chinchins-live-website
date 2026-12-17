# Chinchins Live (`chinchinslive`) — Firebase FCM A-to-Z Setup Guide

## 1. Laravel Backend (ইতোমধ্যেই সেটআপ সম্পন্ন)
- Service Account JSON (`chinchinslive`) লোকালি `storage/app/firebase/chinchinslive-firebase-adminsdk.json`-এ সেভ করা আছে (এবং `.gitignore`-এ যুক্ত করা আছে যাতে প্রাইভেট কি GitHub-এ লিক না হয়)।
- **VPS / Production Server-এ Deploy করার পর:** এই JSON ফাইলটি সার্ভারের `storage/app/firebase/chinchinslive-firebase-adminsdk.json` পাথে আপলোড করবে (অথবা Admin Panel → Firebase Apps থেকে JSON পেস্ট করবে)।
- `PushNotificationService::sendIncomingCallPush()` এবং `sendChatMessagePush()` এখন সরাসরি Firebase HTTP v1 দিয়ে `incoming_call` (`room_id`, `channel_id`, `call_type`, `caller_id`, `caller_name`) এবং `chat_message` (`conversation_id`, `sender_id`) পেলোড পাঠায়।
- Token Sync Endpoints:
  - Login / Refresh: `POST /api/update-fcm-token` (`{ "fcm_token": "...", "device_type": "android|ios" }`)
  - Logout Clear: `POST /api/fcm/clear-token` (`{ "fcm_token": "..." }`)

## 2. Flutter Project (`com.chinchins.chinchins_live`) Setup
1. Flutter প্রজেক্টের রুট ফোল্ডারে রান করো:
```bash
dart pub global activate flutterfire_cli
flutterfire configure --project=chinchinslive
```
2. `pubspec.yaml`-এ প্যাকেজ যুক্ত করো:
```yaml
dependencies:
  firebase_core: ^3.6.0
  firebase_messaging: ^15.1.3
  flutter_local_notifications: ^17.2.3
  flutter_callkit_incoming: ^2.0.4+1
```
3. `docs/flutter_fcm/lib/services/fcm_push_service.dart` ফাইলটি তোমার Flutter প্রজেক্টের `lib/services/fcm_push_service.dart`-এ কপি করো।
4. `main.dart`-এ ইনিশিয়ালাইজ করো:
```dart
import 'package:firebase_core/firebase_core.dart';
import 'firebase_options.dart';
import 'services/fcm_push_service.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp(options: DefaultFirebaseOptions.currentPlatform);
  await FcmPushService.instance.initialize(
    baseUrl: 'https://chinchins.live',
    onIncomingCall: (data) {
      // Open Incoming Call Screen / CallKit with data['room_id'], data['caller_id'], data['caller_name'], data['call_type']
    },
    onOpenChat: (data) {
      // Navigate to Chat Screen with data['conversation_id'] / data['sender_id']
    },
  );
  runApp(const MyApp());
}
```
5. Login-এর পর `await FcmPushService.instance.syncTokenWithBackend(authToken: token);` এবং Logout-এ `await FcmPushService.instance.clearTokenOnLogout();` কল করো।
