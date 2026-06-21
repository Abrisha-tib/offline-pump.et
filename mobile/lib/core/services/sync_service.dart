import 'package:flutter/foundation.dart';
import 'package:palabapay_mobile/core/services/api_service.dart';
import 'package:palabapay_mobile/core/services/database_service.dart';
import 'package:palabapay_mobile/core/services/storage_service.dart';
import 'package:palabapay_mobile/core/config/app_config.dart';
import 'package:palabapay_mobile/core/providers/connectivity_provider.dart';
import 'package:palabapay_mobile/core/models/customer.dart';
import 'package:palabapay_mobile/core/models/meter_reading.dart';
import 'package:palabapay_mobile/core/models/bill.dart';

class SyncService with ChangeNotifier {
  final ApiService _apiService = ApiService.instance;
  final DatabaseService _database = DatabaseService.instance;
  final StorageService _storage = StorageService.instance;
  final ConnectivityProvider _connectivityProvider = ConnectivityProvider();

  bool _isSyncing = false;
  String? _syncStatus;
  DateTime? _lastSyncTime;
  int _pendingUploads = 0;
  int _pendingDownloads = 0;

  bool get isSyncing => _isSyncing;
  String? get syncStatus => _syncStatus;
  DateTime? get lastSyncTime => _lastSyncTime;
  int get pendingUploads => _pendingUploads;
  int get pendingDownloads => _pendingDownloads;

  SyncService() {
    _loadLastSyncTime();
    _checkPendingChanges();
  }

  Future<void> _loadLastSyncTime() async {
    final lastSyncStr = await _storage.getStringPref(AppConfig.keyLastSync);
    if (lastSyncStr != null) {
      _lastSyncTime = DateTime.parse(lastSyncStr);
      notifyListeners();
    }
  }

  Future<void> _saveLastSyncTime() async {
    await _storage.setStringPref(AppConfig.keyLastSync, DateTime.now().toIso8601String());
    _lastSyncTime = DateTime.now();
    notifyListeners();
  }

  Future<void> _checkPendingChanges() async {
    final dirtyReadings = await _database.getMeterReadings(onlyDirty: true);
    final dirtyBills = await _database.getBills(onlyDirty: true);
    _pendingUploads = dirtyReadings.length + dirtyBills.length;
    notifyListeners();
  }

  Future<bool> sync() async {
    if (!_connectivityProvider.isOnline) {
      _syncStatus = 'No internet connection';
      notifyListeners();
      return false;
    }

    if (_isSyncing) {
      return false;
    }

    _isSyncing = true;
    _syncStatus = 'Starting sync...';
    notifyListeners();

    try {
      // Step 1: Upload offline changes
      _syncStatus = 'Uploading offline changes...';
      notifyListeners();
      final uploadSuccess = await _uploadOfflineChanges();

      if (!uploadSuccess) {
        _syncStatus = 'Failed to upload changes';
        _isSyncing = false;
        notifyListeners();
        return false;
      }

      // Step 2: Download latest data
      _syncStatus = 'Downloading latest data...';
      notifyListeners();
      final downloadSuccess = await _downloadLatestData();

      if (!downloadSuccess) {
        _syncStatus = 'Failed to download data';
        _isSyncing = false;
        notifyListeners();
        return false;
      }

      // Step 3: Update sync timestamp
      await _saveLastSyncTime();
      await _checkPendingChanges();

      _syncStatus = 'Sync completed successfully';
      _isSyncing = false;
      notifyListeners();
      return true;

    } catch (e) {
      _syncStatus = 'Sync failed: ${e.toString()}';
      _isSyncing = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> _uploadOfflineChanges() async {
    try {
      // Get dirty meter readings
      final dirtyReadings = await _database.getMeterReadings(onlyDirty: true);
      
      if (dirtyReadings.isNotEmpty) {
        final readingsData = dirtyReadings.map((reading) => {
          'customer_id': reading.customerId,
          'current_reading': reading.currentReading,
          'reading_date': reading.readingDate,
          'previous_reading': reading.previousReading,
          'notes': reading.notes,
          'created_at': reading.createdAt,
        }).toList();

        final response = await _apiService.post('/sync/upload', data: {
          'meter_readings': readingsData,
          'device_timestamp': DateTime.now().toIso8601String(),
        });

        if (response.isSuccess) {
          // Mark readings as synced
          for (var reading in dirtyReadings) {
            reading.isDirty = false;
            await _database.updateMeterReading(reading);
          }
        } else {
          return false;
        }
      }

      return true;
    } catch (e) {
      print('Upload failed: $e');
      return false;
    }
  }

  Future<bool> _downloadLatestData() async {
    try {
      final lastSync = _lastSyncTime?.toIso8601String();

      // Download customers
      final customersResponse = await _apiService.get('/customers/sync', queryParameters: {
        'since': lastSync,
        'limit': 1000,
      });

      if (customersResponse.isSuccess && customersResponse.data['data'] != null) {
        final customersData = customersResponse.data['data'] as List;
        for (var customerData in customersData) {
          final customer = Customer.fromJson(customerData);
          await _database.insertCustomer(customer);
        }
      }

      // Download meter readings
      final readingsResponse = await _apiService.get('/meter-readings/sync', queryParameters: {
        'since': lastSync,
        'limit': 1000,
      });

      if (readingsResponse.isSuccess && readingsResponse.data['data'] != null) {
        final readingsData = readingsResponse.data['data'] as List;
        for (var readingData in readingsData) {
          final reading = MeterReading.fromJson(readingData);
          await _database.insertMeterReading(reading);
        }
      }

      // Download bills
      final billsResponse = await _apiService.get('/bills/sync', queryParameters: {
        'since': lastSync,
        'limit': 1000,
      });

      if (billsResponse.isSuccess && billsResponse.data['data'] != null) {
        final billsData = billsResponse.data['data'] as List;
        for (var billData in billsData) {
          final bill = Bill.fromJson(billData);
          await _database.insertBill(bill);
        }
      }

      return true;
    } catch (e) {
      print('Download failed: $e');
      return false;
    }
  }

  Future<void> checkSyncStatus() async {
    if (!_connectivityProvider.isOnline) {
      _syncStatus = 'Offline - sync not available';
      notifyListeners();
      return;
    }

    try {
      final lastSync = _lastSyncTime?.toIso8601String();
      final response = await _apiService.get('/sync/status', queryParameters: {
        'last_sync': lastSync,
      });

      if (response.isSuccess && response.data['data'] != null) {
        final data = response.data['data'];
        final pendingChanges = data['pending_changes'];
        _pendingDownloads = (pendingChanges['customers'] ?? 0) + 
                           (pendingChanges['meter_readings'] ?? 0) + 
                           (pendingChanges['bills'] ?? 0);
        await _checkPendingChanges();
        notifyListeners();
      }
    } catch (e) {
      print('Error checking sync status: $e');
    }
  }
}
