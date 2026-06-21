class Customer {
  final int id;
  final String name;
  final String referenceCode;
  final String? phone;
  final String? meterNo;
  final double? meterInch;
  final String? address;
  final String? kebele;
  final String customerType;
  final String status;
  final bool meterChanged;
  final String? meterChangeReason;
  final int? billerId;
  final String? updatedAt;
  final String? syncedAt;
  bool isDirty;

  Customer({
    required this.id,
    required this.name,
    required this.referenceCode,
    this.phone,
    this.meterNo,
    this.meterInch,
    this.address,
    this.kebele,
    this.customerType = 'personnel',
    this.status = 'active',
    this.meterChanged = false,
    this.meterChangeReason,
    this.billerId,
    this.updatedAt,
    this.syncedAt,
    this.isDirty = false,
  });

  factory Customer.fromJson(Map<String, dynamic> json) {
    return Customer(
      id: json['id'],
      name: json['name'],
      referenceCode: json['reference_code'],
      phone: json['phone'],
      meterNo: json['meter_no'],
      meterInch: json['meter_inch']?.toDouble(),
      address: json['address'],
      kebele: json['kebele'],
      customerType: json['customer_type'] ?? 'personnel',
      status: json['status'] ?? 'active',
      meterChanged: json['meter_changed'] ?? false,
      meterChangeReason: json['meter_change_reason'],
      billerId: json['biller_id'],
      updatedAt: json['updated_at'],
      syncedAt: json['synced_at'],
    );
  }

  factory Customer.fromMap(Map<String, dynamic> map) {
    return Customer(
      id: map['id'],
      name: map['name'],
      referenceCode: map['reference_code'],
      phone: map['phone'],
      meterNo: map['meter_no'],
      meterInch: map['meter_inch']?.toDouble(),
      address: map['address'],
      kebele: map['kebele'],
      customerType: map['customer_type'] ?? 'personnel',
      status: map['status'] ?? 'active',
      meterChanged: (map['meter_changed'] ?? 0) == 1,
      meterChangeReason: map['meter_change_reason'],
      billerId: map['biller_id'],
      updatedAt: map['updated_at'],
      syncedAt: map['synced_at'],
      isDirty: (map['is_dirty'] ?? 0) == 1,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'reference_code': referenceCode,
      'phone': phone,
      'meter_no': meterNo,
      'meter_inch': meterInch,
      'address': address,
      'kebele': kebele,
      'customer_type': customerType,
      'status': status,
      'meter_changed': meterChanged,
      'meter_change_reason': meterChangeReason,
      'biller_id': billerId,
      'updated_at': updatedAt,
    };
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'name': name,
      'reference_code': referenceCode,
      'phone': phone,
      'meter_no': meterNo,
      'meter_inch': meterInch,
      'address': address,
      'kebele': kebele,
      'customer_type': customerType,
      'status': status,
      'meter_changed': meterChanged ? 1 : 0,
      'meter_change_reason': meterChangeReason,
      'biller_id': billerId,
      'updated_at': updatedAt,
      'synced_at': syncedAt,
      'is_dirty': isDirty ? 1 : 0,
    };
  }

  String get displayName => name;
  String get displayReference => referenceCode;
}
