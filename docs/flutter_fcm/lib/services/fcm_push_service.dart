import 'dart:convert';
import 'dart:io';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;

/// Top-level background/terminated FCM handler (MUST be top-level & annotated)
@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  debugPrint('[FCM Background] type=${message.data['type']} data=${message.data}');
  // If using flutter_callkit_incoming and message.data['type'] == 'incoming_call',
  // trigger FlutterCallkitIncoming.showCallkitIncoming(...) here.
}

/// Complete FCM Push Notification Service for Chinchins Live (chinchinslive)
/// Handles: Permissions (Android 13+ / iOS), Token Sync + Refresh + Logout Clear,
/// Foreground, Background, Terminated states, and Deep Linking for Incoming Calls & Chat Messages.
class FcmPushService {
  static final FcmPushService instance = FcmPushService._internal();
  FcmPushService._internal();

  final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  final FlutterLocalNotificationsPlugin _localNotifications = FlutterLocalNotificationsPlugin();

  String _baseUrl = 'https://chinchins.live';
  String? _authToken;
  String? _activeChatConversationId;

  void Function(Map<String, dynamic> data)? onIncomingCall;
  void Function(Map<String, dynamic> data)? onOpenChat;

  static const AndroidNotificationChannel _chatChannel = AndroidNotificationChannel(
    'chinchins_chat_channel',
    'Chat Messages',
    description: 'Real-time chat notifications from Chinchins Live',
    importance: Importance.high,
  );

  static const AndroidNotificationChannel _callChannel = AndroidNotificationChannel(
    'chinchins_call_channel',
    'Incoming Calls',
    description: 'High-priority incoming video and audio calls',
    importance: Importance.max,
    playSound: true,
  );

  /// Call once in main() AFTER Firebase.initializeApp(options: DefaultFirebaseOptions.currentPlatform)
  Future<void> initialize({
    required String baseUrl,
    void Function(Map<String, dynamic> data)? onIncomingCall,
    void Function(Map<String, dynamic> data)? onOpenChat,
  }) async {
    _baseUrl = baseUrl.endsWith('/') ? baseUrl.substring(0, baseUrl.length - 1) : baseUrl;
    this.onIncomingCall = onIncomingCall;
    this.onOpenChat = onOpenChat;

    // 1. Register top-level background handler
    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

    // 2. Request Permissions (Android 13+ POST_NOTIFICATIONS & iOS)
    await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
      criticalAlert: true,
    );

    await _messaging.setForegroundNotificationPresentationOptions(
      alert: true,
      badge: true,
      sound: true,
    );

    // 3. Setup flutter_local_notifications channels
    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const iosInit = DarwinInitializationSettings();
    await _localNotifications.initialize(
      const InitializationSettings(android: androidInit, iOS: iosInit),
      onDidReceiveNotificationResponse: (resp) {
        if (resp.payload != null && resp.payload!.isNotEmpty) {
          try {
            final data = jsonDecode(resp.payload!) as Map<String, dynamic>;
            _handleNavigation(data);
          } catch (_) {}
        }
      },
    );

    final androidPlugin = _localNotifications
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await androidPlugin?.createNotificationChannel(_chatChannel);
    await androidPlugin?.createNotificationChannel(_callChannel);

    // 4. Foreground State Handler
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      final data = message.data;
      final type = (data['type'] ?? '').toString();

      if (type == 'incoming_call') {
        onIncomingCall?.call(data);
        return;
      }

      if (type == 'chat_message') {
        final convId = (data['conversation_id'] ?? data['sender_id'] ?? '').toString();
        if (_activeChatConversationId != null && _activeChatConversationId == convId) {
          return; // User is already inside this chat screen
        }
      }

      _showLocalNotification(message);
    });

    // 5. Background Tap Handler
    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
      _handleNavigation(message.data);
    });

    // 6. Terminated (Cold Start) Tap Handler
    final initialMessage = await _messaging.getInitialMessage();
    if (initialMessage != null) {
      _handleNavigation(initialMessage.data);
    }

    // 7. Auto-sync token on refresh
    _messaging.onTokenRefresh.listen((newToken) {
      if (_authToken != null) {
        syncTokenWithBackend(authToken: _authToken!, fcmTokenOverride: newToken);
      }
    });
  }

  /// Set currently open chat conversation ID to suppress foreground banner for that chat
  void setActiveChat(String? conversationOrSenderId) {
    _activeChatConversationId = conversationOrSenderId;
  }

  /// Call immediately after user login
  Future<void> syncTokenWithBackend({required String authToken, String? fcmTokenOverride}) async {
    _authToken = authToken;
    final token = fcmTokenOverride ?? await _messaging.getToken();
    if (token == null || token.isEmpty) return;

    final deviceType = kIsWeb ? 'web' : (Platform.isIOS ? 'ios' : 'android');
    try {
      await http.post(
        Uri.parse('$_baseUrl/api/update-fcm-token'),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $authToken',
        },
        body: jsonEncode({
          'fcm_token': token,
          'device_type': deviceType,
          'package_name': 'com.chinchins.chinchins_live',
        }),
      );
    } catch (e) {
      debugPrint('[FCM] Failed to sync token: $e');
    }
  }

  /// Call on user logout to deactivate token on Laravel backend
  Future<void> clearTokenOnLogout() async {
    if (_authToken == null) return;
    final token = await _messaging.getToken();
    try {
      await http.post(
        Uri.parse('$_baseUrl/api/fcm/clear-token'),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $_authToken',
        },
        body: jsonEncode({'fcm_token': token ?? ''}),
      );
    } catch (e) {
      debugPrint('[FCM] Failed to clear token: $e');
    } finally {
      _authToken = null;
    }
  }

  void _handleNavigation(Map<String, dynamic> data) {
    final type = (data['type'] ?? '').toString();
    if (type == 'incoming_call') {
      onIncomingCall?.call(data);
    } else if (type == 'chat_message') {
      onOpenChat?.call(data);
    }
  }

  Future<void> _showLocalNotification(RemoteMessage message) async {
    final title = message.notification?.title ?? message.data['sender_name'] ?? 'Chinchins Live';
    final body = message.notification?.body ?? message.data['text'] ?? 'New notification';
    final isCall = message.data['type'] == 'incoming_call';

    await _localNotifications.show(
      DateTime.now().millisecondsSinceEpoch ~/ 1000,
      title,
      body,
      NotificationDetails(
        android: AndroidNotificationDetails(
          isCall ? _callChannel.id : _chatChannel.id,
          isCall ? _callChannel.name : _chatChannel.name,
          importance: isCall ? Importance.max : Importance.high,
          priority: Priority.high,
          fullScreenIntent: isCall,
        ),
        iOS: const DarwinNotificationDetails(presentAlert: true, presentSound: true),
      ),
      payload: jsonEncode(message.data),
    );
  }
}
