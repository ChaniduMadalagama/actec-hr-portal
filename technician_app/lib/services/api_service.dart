// ignore_for_file: avoid_print
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../models/user.dart';
import '../models/job.dart';

class ApiService {
  static String? _baseUrlOverride;
  static const String defaultBaseUrl = 'http://192.168.1.22:8000/api/v1';

  static Future<String> get baseUrl async {
    if (_baseUrlOverride != null) return _baseUrlOverride!;
    final prefs = await SharedPreferences.getInstance();
    final stored = prefs.getString('api_base_url');
    if (stored == null || stored.contains('192.168.1.15')) {
      await prefs.setString('api_base_url', defaultBaseUrl);
      _baseUrlOverride = defaultBaseUrl;
      return defaultBaseUrl;
    }
    _baseUrlOverride = stored;
    return _baseUrlOverride!;
  }

  static Future<void> setBaseUrl(String newUrl) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('api_base_url', newUrl);
    _baseUrlOverride = newUrl;
  }

  // Helper request sender with logging built-in
  static Future<http.Response> _sendRequest(
    String method,
    String path, {
    Map<String, String>? headers,
    dynamic body,
  }) async {
    final base = await baseUrl;
    final url = Uri.parse('$base$path');
    final Map<String, String> requestHeaders = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...?headers,
    };

    // Print Request Details to Console
    print('📡 --- HTTP REQUEST ---');
    print('METHOD : $method');
    print('URL    : $url');
    print('HEADERS: $requestHeaders');
    if (body != null) {
      print('BODY   : $body');
    }
    print('----------------------');

    http.Response response;
    try {
      if (method == 'POST') {
        response = await http.post(url, headers: requestHeaders, body: body);
      } else {
        response = await http.get(url, headers: requestHeaders);
      }
    } catch (e) {
      print('❌ HTTP CONNECTION ERROR: $e');
      rethrow;
    }

    // Print Response Details to Console
    print('📥 --- HTTP RESPONSE ---');
    print('STATUS : ${response.statusCode}');
    print('BODY   : ${response.body}');
    print('-----------------------');

    return response;
  }

  static Future<Map<String, dynamic>> login(
    String username,
    String password,
  ) async {
    try {
      final response = await _sendRequest(
        'POST',
        '/auth/login',
        body: jsonEncode({'username': username, 'password': password}),
      );

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data['token'] != null) {
        // Save token & user profile
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('api_token', data['token']);
        await prefs.setString('user_profile', jsonEncode(data['user']));

        // Parse and return user
        return {'success': true, 'user': User.fromJson(data['user'])};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Invalid credentials',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Failed to connect to the server: $e',
      };
    }
  }

  static Future<User?> getCachedUser() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final userStr = prefs.getString('user_profile');
      if (userStr != null) {
        return User.fromJson(jsonDecode(userStr));
      }
    } catch (e) {
      print('Error decoding cached user: $e');
    }
    return null;
  }

  static Future<void> changePassword(
    String currentPassword,
    String newPassword,
    String confirmPassword,
  ) async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('api_token');
    if (token == null) throw Exception('Not logged in');

    final response = await _sendRequest(
      'POST',
      '/auth/change-password',
      headers: {'Authorization': 'Bearer $token'},
      body: jsonEncode({
        'current_password': currentPassword,
        'new_password': newPassword,
        'new_password_confirmation': confirmPassword,
      }),
    );

    if (response.statusCode != 200) {
      final data = jsonDecode(response.body);
      throw Exception(data['message'] ?? 'Failed to change password');
    }
  }

  static Future<List<Job>> getAssignedJobs() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) {
        print('⚠️ API ERROR: Missing stored api_token');
        return [];
      }

      final response = await _sendRequest(
        'GET',
        '/tech/jobs/assigned',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is List) {
          return decoded
              .map((json) => Job.fromJson(json as Map<String, dynamic>))
              .toList();
        } else if (decoded is Map && decoded['data'] != null) {
          final List<dynamic> jobsJson = decoded['data'];
          return jobsJson
              .map((json) => Job.fromJson(json as Map<String, dynamic>))
              .toList();
        }
      }
      return [];
    } catch (e) {
      print('❌ ERROR GETTING JOBS: $e');
      return [];
    }
  }

  static Future<Map<String, dynamic>> startRoute(int jobId) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final response = await _sendRequest(
        'POST',
        '/tech/jobs/$jobId/start-route',
        headers: {'Authorization': 'Bearer $token'},
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return {'success': true};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to start route',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<User?> getProfile() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return null;

      final response = await _sendRequest(
        'GET',
        '/user/profile',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final user = User.fromJson(data);
        await prefs.setString('user_profile', jsonEncode(data));
        return user;
      }
    } catch (e) {
      print('Error fetching profile: $e');
    }
    return null;
  }

  static Future<Map<String, dynamic>> checkIn(
    int jobId,
    double lat,
    double lng, {
    List<int>? memberIds,
  }) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final bodyMap = <String, dynamic>{
        'hardware_timestamp': DateTime.now().toIso8601String(),
        'latitude': lat,
        'longitude': lng,
      };
      if (memberIds != null && memberIds.isNotEmpty) {
        bodyMap['member_ids'] = memberIds;
      }

      final response = await _sendRequest(
        'POST',
        '/tech/jobs/$jobId/check-in',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode(bodyMap),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return {'success': true};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to check in',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<Map<String, dynamic>> checkOut(
    int jobId,
    double lat,
    double lng, {
    List<int>? memberIds,
  }) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final bodyMap = <String, dynamic>{
        'hardware_timestamp': DateTime.now().toIso8601String(),
        'latitude': lat,
        'longitude': lng,
      };
      if (memberIds != null && memberIds.isNotEmpty) {
        bodyMap['member_ids'] = memberIds;
      }

      final response = await _sendRequest(
        'POST',
        '/tech/jobs/$jobId/check-out',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode(bodyMap),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return {'success': true};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to check out',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<Map<String, dynamic>> pauseJob(
    int jobId,
    double lat,
    double lng,
  ) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final response = await _sendRequest(
        'POST',
        '/tech/jobs/$jobId/pause',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode({'latitude': lat, 'longitude': lng}),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return {'success': true};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to pause job',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<Map<String, dynamic>> resumeJob(
    int jobId,
    double lat,
    double lng,
  ) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final response = await _sendRequest(
        'POST',
        '/tech/jobs/$jobId/resume',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode({'latitude': lat, 'longitude': lng}),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return {'success': true};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to resume job',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<Map<String, dynamic>> uploadJobPhoto(
    int jobId,
    String imagePath,
  ) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final base = await baseUrl;
      final uri = Uri.parse('$base/tech/jobs/$jobId/photos');

      var request = http.MultipartRequest('POST', uri);
      request.headers['Authorization'] = 'Bearer $token';
      request.headers['Accept'] = 'application/json';

      request.files.add(await http.MultipartFile.fromPath('photo', imagePath));

      print('📡 --- HTTP MULTIPART REQUEST ---');
      print('URL: $uri');

      var streamedResponse = await request.send();
      var response = await http.Response.fromStream(streamedResponse);

      print('📥 --- HTTP RESPONSE ---');
      print('STATUS : ${response.statusCode}');
      print('BODY   : ${response.body}');

      final data = jsonDecode(response.body);
      if (response.statusCode == 201) {
        return {'success': true, 'photo': data['photo']};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to upload photo',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<Map<String, dynamic>> applyForLeave(
    String type,
    String startDate,
    String endDate,
    String reason,
  ) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return {'success': false, 'message': 'Not logged in'};

      final response = await _sendRequest(
        'POST',
        '/tech/leaves',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode({
          'leave_type': type,
          'start_date': startDate,
          'end_date': endDate,
          'reason': reason,
        }),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 201) {
        return {'success': true, 'leave': data['leave']};
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Failed to submit leave request',
        };
      }
    } catch (e) {
      return {'success': false, 'message': 'Connection error: $e'};
    }
  }

  static Future<List<dynamic>> getMyTimeLogs() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/tech/logs/time-tracking',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is Map && decoded['data'] != null) {
          return decoded['data'] as List<dynamic>;
        } else if (decoded is List) {
          return decoded;
        }
      }
    } catch (e) {
      print('Error fetching time logs: $e');
    }
    return [];
  }

  static Future<List<dynamic>> getMyLeaves() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/tech/leaves',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['leaves'] ?? [];
      }
    } catch (e) {
      print('Error fetching leaves: $e');
    }
    return [];
  }

  static Future<List<dynamic>> getAdminTechnicians() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/admin/users/technicians',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data as List<dynamic>;
      }
    } catch (e) {
      print('Error fetching technicians: $e');
    }
    return [];
  }

  static Future<List<dynamic>> getAdminTimeLogs() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/admin/logs/time-tracking',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is Map && decoded['data'] != null) {
          return decoded['data'] as List<dynamic>;
        } else if (decoded is List) {
          return decoded;
        }
      }
    } catch (e) {
      print('Error fetching admin time logs: $e');
    }
    return [];
  }

  static Future<List<dynamic>> getAdminJobs({String status = 'active'}) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/admin/jobs?status=$status',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is Map && decoded['data'] != null) {
          return decoded['data'] as List<dynamic>;
        } else if (decoded is List) {
          return decoded;
        }
      }
    } catch (e) {
      print('Error fetching admin jobs: $e');
    }
    return [];
  }

  static Future<List<dynamic>> getAdminLeaves() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return [];

      final response = await _sendRequest(
        'GET',
        '/admin/leaves',
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded is Map && decoded['data'] != null) {
          return decoded['data'] as List<dynamic>;
        } else if (decoded is List) {
          return decoded;
        }
      }
    } catch (e) {
      print('Error fetching admin leaves: $e');
    }
    return [];
  }

  static Future<void> updateLocation(double lat, double lng) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('api_token');
      if (token == null) return;

      await _sendRequest(
        'POST',
        '/tech/location',
        headers: {'Authorization': 'Bearer $token'},
        body: jsonEncode({'latitude': lat, 'longitude': lng}),
      );
    } catch (e) {
      print('Location update failed: $e');
    }
  }

  static Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('api_token');
    await prefs.remove('user_profile');
  }

  static Future<bool> isLoggedIn() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('api_token') != null;
  }
}
