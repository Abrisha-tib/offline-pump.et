class User {
  final int id;
  final String name;
  final String email;
  final int? tenantId;
  final List<String> roles;
  final List<String> permissions;

  User({
    required this.id,
    required this.name,
    required this.email,
    this.tenantId,
    this.roles = const [],
    this.permissions = const [],
  });

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'],
      name: json['name'],
      email: json['email'],
      tenantId: json['tenant_id'],
      roles: json['roles'] != null 
          ? List<String>.from(json['roles']) 
          : [],
      permissions: json['permissions'] != null 
          ? List<String>.from(json['permissions']) 
          : [],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'email': email,
      'tenant_id': tenantId,
      'roles': roles,
      'permissions': permissions,
    };
  }

  bool hasPermission(String permission) {
    return permissions.contains(permission);
  }

  bool hasRole(String role) {
    return roles.contains(role);
  }
}
