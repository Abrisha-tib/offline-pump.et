class MeterReading {
  final int id;
  final int customerId;
  final double? previousReading;
  final double currentReading;
  final double? consumption;
  final String readingDate;
  final String status;
  final int? readBy;
  final String? notes;
  final bool meterChanged;
  final String? meterChangeReason;
  final int? billId;
  final String? createdAt;
  final String? updatedAt;
  final String? syncedAt;
  bool isDirty;

  MeterReading({
    required this.id,
    required this.customerId,
    this.previousReading,
    required this.currentReading,
    this.consumption,
    required this.readingDate,
    this.status = 'pending',
    this.readBy,
    this.notes,
    this.meterChanged = false,
    this.meterChangeReason,
    this.billId,
    this.createdAt,
    this.updatedAt,
    this.syncedAt,
    this.isDirty = false,
  });

  factory MeterReading.fromJson(Map<String, dynamic> json) {
    return MeterReading(
      id: json['id'],
      customerId: json['customer_id'],
      previousReading: json['previous_reading']?.toDouble(),
      currentReading: json['current_reading']?.toDouble(),
      consumption: json['consumption']?.toDouble(),
      readingDate: json['reading_date'],
      status: json['status'] ?? 'pending',
      readBy: json['read_by'],
      notes: json['notes'],
      meterChanged: json['meter_changed'] ?? false,
      meterChangeReason: json['meter_change_reason'],
      billId: json['bill_id'],
      createdAt: json['created_at'],
      updatedAt: json['updated_at'],
    );
  }

  factory MeterReading.fromMap(Map<String, dynamic> map) {
    return MeterReading(
      id: map['id'],
      customerId: map['customer_id'],
      previousReading: map['previous_reading']?.toDouble(),
      currentReading: map['current_reading']?.toDouble(),
      consumption: map['consumption']?.toDouble(),
      readingDate: map['reading_date'],
      status: map['status'] ?? 'pending',
      readBy: map['read_by'],
      notes: map['notes'],
      meterChanged: (map['meter_changed'] ?? 0) == 1,
      meterChangeReason: map['meter_change_reason'],
      billId: map['bill_id'],
      createdAt: map['created_at'],
      updatedAt: map['updated_at'],
      syncedAt: map['synced_at'],
      isDirty: (map['is_dirty'] ?? 0) == 1,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'customer_id': customerId,
      'previous_reading': previousReading,
      'current_reading': currentReading,
      'consumption': consumption,
      'reading_date': readingDate,
      'status': status,
      'read_by': readBy,
      'notes': notes,
      'meter_changed': meterChanged,
      'meter_change_reason': meterChangeReason,
      'bill_id': billId,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'customer_id': customerId,
      'previous_reading': previousReading,
      'current_reading': currentReading,
      'consumption': consumption,
      'reading_date': readingDate,
      'status': status,
      'read_by': readBy,
      'notes': notes,
      'meter_changed': meterChanged ? 1 : 0,
      'meter_change_reason': meterChangeReason,
      'bill_id': billId,
      'created_at': createdAt,
      'updated_at': updatedAt,
      'synced_at': syncedAt,
      'is_dirty': isDirty ? 1 : 0,
    };
  }

  bool get isFlagged => status == 'flagged';
  bool get isBilled => status == 'billed';
  bool get isPending => status == 'pending';
}
