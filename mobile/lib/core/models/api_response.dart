class ApiResponse<T> {
  final T? data;
  final String? message;
  final int? statusCode;
  final bool isSuccess;

  ApiResponse({
    this.data,
    this.message,
    this.statusCode,
    required this.isSuccess,
  });

  factory ApiResponse.success(T data) {
    return ApiResponse<T>(
      data: data,
      isSuccess: true,
    );
  }

  factory ApiResponse.failure({
    String? message,
    int? statusCode,
  }) {
    return ApiResponse<T>(
      message: message,
      statusCode: statusCode,
      isSuccess: false,
    );
  }
}
