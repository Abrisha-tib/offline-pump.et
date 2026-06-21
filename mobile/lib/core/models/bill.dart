class Bill {
  final int id;
  final int customerId;
  final String billingMonth;
  final double amount;
  final double penaltyAmount;
  final double totalAmount;
  final String? dueDate;
  final String status;
  final int? issuedBy;
  final String? createdAt;
  final String? updatedAt;
  final String? syncedAt;
  bool isDirty;

  Bill({
    required this.id,
    required this.customerId,
    required this.billingMonth,
    required this.amount,
    this.penaltyAmount = 0,
    required this.totalAmount,
    this.dueDate,
    this.status = 'pending',
    this.issuedBy,
    this.createdAt,
    this.updatedAt,
    this.syncedAt,
    this.isDirty = false,
  });

  factory Bill.fromJson(Map<String, dynamic> json) {
    return Bill(
      id: json['id'],
      customerId: json['customer_id'],
      billingMonth: json['billing_month'],
      amount: json['amount']?.toDouble(),
      penaltyAmount: json['penalty_amount']?.toDouble() ?? 0,
      totalAmount: json['total_amount']?.toDouble(),
      dueDate: json['due_date'],
      status: json['status'] ?? 'pending',
      issuedBy: json['issued_by'],
      createdAt: json['created_at'],
      updatedAt: json['updated_at'],
    );
  }

  factory Bill.fromMap(Map<String, dynamic> map) {
    return Bill(
      id: map['id'],
      customerId: map['customer_id'],
      billingMonth: map['billing_month'],
      amount: map['amount']?.toDouble(),
      penaltyAmount: map['penalty_amount']?.toDouble() ?? 0,
      totalAmount: map['total_amount']?.toDouble(),
      dueDate: map['due_date'],
      status: map['status'] ?? 'pending',
      issuedBy: map['issued_by'],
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
      'billing_month': billingMonth,
      'amount': amount,
      'penalty_amount': penaltyAmount,
      'total_amount': totalAmount,
      'due_date': dueDate,
      'status': status,
      'issued_by': issuedBy,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'customer_id': customerId,
      'billing_month': billingMonth,
      'amount': amount,
      'penalty_amount': penaltyAmount,
      'total_amount': totalAmount,
      'due_date': dueDate,
      'status': status,
      'issued_by': issuedBy,
      'created_at': createdAt,
      'updated_at': updatedAt,
      'synced_at': syncedAt,
      'is_dirty': isDirty ? 1 : 0,
    };
  }

  bool get isPaid => status == 'paid';
  bool get isPending => status == 'pending';
  bool get isOverdue {
    if (dueDate == null) return false;
    final due = DateTime.parse(dueDate!);
    return DateTime.now().isAfter(due) && !isPaid;
  }
  bool get isVoided => status == 'voided';
}
