import 'package:sqflite/sqflite.dart';
import 'package:path/path.dart';
import 'package:palabapay_mobile/core/config/app_config.dart';
import 'package:palabapay_mobile/core/models/customer.dart';
import 'package:palabapay_mobile/core/models/meter_reading.dart';
import 'package:palabapay_mobile/core/models/bill.dart';

class DatabaseService {
  static final DatabaseService _instance = DatabaseService._internal();
  factory DatabaseService() => _instance;
  static DatabaseService get instance => _instance;
  DatabaseService._internal();

  Database? _database;

  Future<void> initialize() async {
    final databasePath = await getDatabasesPath();
    final path = join(databasePath, AppConfig.databaseName);

    _database = await openDatabase(
      path,
      version: AppConfig.databaseVersion,
      onCreate: _onCreate,
      onUpgrade: _onUpgrade,
    );
  }

  Future<Database> get database async {
    if (_database != null) return _database!;
    await initialize();
    return _database!;
  }

  Future<void> _onCreate(Database db, int version) async {
    // Customers table
    await db.execute('''
      CREATE TABLE customers (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL,
        reference_code TEXT NOT NULL,
        phone TEXT,
        meter_no TEXT,
        meter_inch REAL,
        address TEXT,
        kebele TEXT,
        customer_type TEXT,
        status TEXT,
        meter_changed INTEGER DEFAULT 0,
        meter_change_reason TEXT,
        biller_id INTEGER,
        updated_at TEXT,
        synced_at TEXT,
        is_dirty INTEGER DEFAULT 0
      )
    ''');

    // Meter readings table
    await db.execute('''
      CREATE TABLE meter_readings (
        id INTEGER PRIMARY KEY,
        customer_id INTEGER NOT NULL,
        previous_reading REAL,
        current_reading REAL NOT NULL,
        consumption REAL,
        reading_date TEXT NOT NULL,
        status TEXT,
        read_by INTEGER,
        notes TEXT,
        meter_changed INTEGER DEFAULT 0,
        meter_change_reason TEXT,
        bill_id INTEGER,
        created_at TEXT,
        updated_at TEXT,
        synced_at TEXT,
        is_dirty INTEGER DEFAULT 0,
        FOREIGN KEY (customer_id) REFERENCES customers(id)
      )
    ''');

    // Bills table
    await db.execute('''
      CREATE TABLE bills (
        id INTEGER PRIMARY KEY,
        customer_id INTEGER NOT NULL,
        billing_month TEXT NOT NULL,
        amount REAL NOT NULL,
        penalty_amount REAL DEFAULT 0,
        total_amount REAL NOT NULL,
        due_date TEXT,
        status TEXT,
        issued_by INTEGER,
        created_at TEXT,
        updated_at TEXT,
        synced_at TEXT,
        is_dirty INTEGER DEFAULT 0,
        FOREIGN KEY (customer_id) REFERENCES customers(id)
      )
    ''');

    // Sync queue table
    await db.execute('''
      CREATE TABLE sync_queue (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        entity_type TEXT NOT NULL,
        entity_id INTEGER,
        action TEXT NOT NULL,
        payload TEXT,
        created_at TEXT NOT NULL,
        retry_count INTEGER DEFAULT 0,
        last_error TEXT
      )
    ''');

    // Create indexes
    await db.execute('CREATE INDEX idx_customers_reference ON customers(reference_code)');
    await db.execute('CREATE INDEX idx_customers_meter ON customers(meter_no)');
    await db.execute('CREATE INDEX idx_meter_readings_customer ON meter_readings(customer_id)');
    await db.execute('CREATE INDEX idx_meter_readings_date ON meter_readings(reading_date)');
    await db.execute('CREATE INDEX idx_bills_customer ON bills(customer_id)');
    await db.execute('CREATE INDEX idx_bills_month ON bills(billing_month)');
    await db.execute('CREATE INDEX idx_sync_queue_entity ON sync_queue(entity_type, entity_id)');
  }

  Future<void> _onUpgrade(Database db, int oldVersion, int newVersion) async {
    // Handle database upgrades
    if (oldVersion < 2) {
      // Add new columns or tables for version 2
    }
  }

  // Customer operations
  Future<int> insertCustomer(Customer customer) async {
    final db = await database;
    return await db.insert('customers', customer.toMap(), conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<Customer>> getCustomers({bool onlyDirty = false}) async {
    final db = await database;
    String query = 'SELECT * FROM customers';
    if (onlyDirty) {
      query += ' WHERE is_dirty = 1';
    }
    query += ' ORDER BY name ASC';
    
    final List<Map<String, dynamic>> maps = await db.rawQuery(query);
    return maps.map((map) => Customer.fromMap(map)).toList();
  }

  Future<Customer?> getCustomer(int id) async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'customers',
      where: 'id = ?',
      whereArgs: [id],
    );
    if (maps.isEmpty) return null;
    return Customer.fromMap(maps.first);
  }

  Future<int> updateCustomer(Customer customer) async {
    final db = await database;
    customer.isDirty = true;
    return await db.update(
      'customers',
      customer.toMap(),
      where: 'id = ?',
      whereArgs: [customer.id],
    );
  }

  Future<int> deleteCustomer(int id) async {
    final db = await database;
    return await db.delete(
      'customers',
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  // Meter reading operations
  Future<int> insertMeterReading(MeterReading reading) async {
    final db = await database;
    return await db.insert('meter_readings', reading.toMap(), conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<MeterReading>> getMeterReadings({int? customerId, bool onlyDirty = false}) async {
    final db = await database;
    String query = 'SELECT * FROM meter_readings';
    List<dynamic> args = [];
    
    if (customerId != null) {
      query += ' WHERE customer_id = ?';
      args.add(customerId);
    }
    
    if (onlyDirty) {
      if (args.isEmpty) {
        query += ' WHERE is_dirty = 1';
      } else {
        query += ' AND is_dirty = 1';
      }
    }
    
    query += ' ORDER BY reading_date DESC';
    
    final List<Map<String, dynamic>> maps = await db.rawQuery(query, args);
    return maps.map((map) => MeterReading.fromMap(map)).toList();
  }

  Future<MeterReading?> getMeterReading(int id) async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'meter_readings',
      where: 'id = ?',
      whereArgs: [id],
    );
    if (maps.isEmpty) return null;
    return MeterReading.fromMap(maps.first);
  }

  Future<int> updateMeterReading(MeterReading reading) async {
    final db = await database;
    reading.isDirty = true;
    return await db.update(
      'meter_readings',
      reading.toMap(),
      where: 'id = ?',
      whereArgs: [reading.id],
    );
  }

  Future<int> deleteMeterReading(int id) async {
    final db = await database;
    return await db.delete(
      'meter_readings',
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  // Bill operations
  Future<int> insertBill(Bill bill) async {
    final db = await database;
    return await db.insert('bills', bill.toMap(), conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<Bill>> getBills({int? customerId, bool onlyDirty = false}) async {
    final db = await database;
    String query = 'SELECT * FROM bills';
    List<dynamic> args = [];
    
    if (customerId != null) {
      query += ' WHERE customer_id = ?';
      args.add(customerId);
    }
    
    if (onlyDirty) {
      if (args.isEmpty) {
        query += ' WHERE is_dirty = 1';
      } else {
        query += ' AND is_dirty = 1';
      }
    }
    
    query += ' ORDER BY billing_month DESC';
    
    final List<Map<String, dynamic>> maps = await db.rawQuery(query, args);
    return maps.map((map) => Bill.fromMap(map)).toList();
  }

  Future<Bill?> getBill(int id) async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'bills',
      where: 'id = ?',
      whereArgs: [id],
    );
    if (maps.isEmpty) return null;
    return Bill.fromMap(maps.first);
  }

  Future<int> updateBill(Bill bill) async {
    final db = await database;
    bill.isDirty = true;
    return await db.update(
      'bills',
      bill.toMap(),
      where: 'id = ?',
      whereArgs: [bill.id],
    );
  }

  Future<int> deleteBill(int id) async {
    final db = await database;
    return await db.delete(
      'bills',
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  // Sync queue operations
  Future<int> addToSyncQueue(String entityType, int? entityId, String action, Map<String, dynamic> payload) async {
    final db = await database;
    return await db.insert('sync_queue', {
      'entity_type': entityType,
      'entity_id': entityId,
      'action': action,
      'payload': payload.toString(),
      'created_at': DateTime.now().toIso8601String(),
      'retry_count': 0,
    });
  }

  Future<List<Map<String, dynamic>>> getSyncQueue() async {
    final db = await database;
    return await db.query('sync_queue', orderBy: 'created_at ASC');
  }

  Future<int> updateSyncQueueItem(int id, {int? retryCount, String? lastError}) async {
    final db = await database;
    final Map<String, dynamic> data = {};
    if (retryCount != null) data['retry_count'] = retryCount;
    if (lastError != null) data['last_error'] = lastError;
    
    return await db.update(
      'sync_queue',
      data,
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  Future<int> deleteSyncQueueItem(int id) async {
    final db = await database;
    return await db.delete(
      'sync_queue',
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  // Utility methods
  Future<void> clearAllData() async {
    final db = await database;
    await db.delete('customers');
    await db.delete('meter_readings');
    await db.delete('bills');
    await db.delete('sync_queue');
  }

  Future<void> close() async {
    final db = await database;
    await db.close();
  }
}
