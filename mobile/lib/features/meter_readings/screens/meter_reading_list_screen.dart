import 'package:flutter/material.dart';
import 'package:palabapay_mobile/core/services/database_service.dart';
import 'package:palabapay_mobile/core/models/meter_reading.dart';
import 'package:palabapay_mobile/core/theme/app_theme.dart';

class MeterReadingListScreen extends StatefulWidget {
  const MeterReadingListScreen({super.key});

  @override
  State<MeterReadingListScreen> createState() => _MeterReadingListScreenState();
}

class _MeterReadingListScreenState extends State<MeterReadingListScreen> {
  final DatabaseService _database = DatabaseService.instance;
  List<MeterReading> _readings = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadReadings();
  }

  Future<void> _loadReadings() async {
    setState(() {
      _isLoading = true;
    });

    try {
      final readings = await _database.getMeterReadings();
      setState(() {
        _readings = readings;
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error loading readings: $e')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Header
        Padding(
          padding: const EdgeInsets.all(AppTheme.spacingMd),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Meter Readings',
                style: AppTheme.heading3,
              ),
              ElevatedButton.icon(
                onPressed: () {
                  // Navigate to add reading
                },
                icon: const Icon(Icons.add),
                label: const Text('New Reading'),
              ),
            ],
          ),
        ),
        // Readings List
        Expanded(
          child: _isLoading
              ? const Center(
                  child: CircularProgressIndicator(),
                )
              : _readings.isEmpty
                  ? Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.speed_outlined,
                            size: 64,
                            color: AppTheme.textDisabled,
                          ),
                          const SizedBox(height: AppTheme.spacingMd),
                          Text(
                            'No meter readings yet',
                            style: AppTheme.bodyMedium.copyWith(
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    )
                  : RefreshIndicator(
                      onRefresh: _loadReadings,
                      child: ListView.builder(
                        padding: const EdgeInsets.symmetric(
                          horizontal: AppTheme.spacingMd,
                        ),
                        itemCount: _readings.length,
                        itemBuilder: (context, index) {
                          final reading = _readings[index];
                          return _ReadingCard(
                            reading: reading,
                            onTap: () {
                              // Navigate to reading details
                            },
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }
}

class _ReadingCard extends StatelessWidget {
  final MeterReading reading;
  final VoidCallback onTap;

  const _ReadingCard({
    required this.reading,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: AppTheme.spacingSm),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        child: Padding(
          padding: const EdgeInsets.all(AppTheme.spacingMd),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Customer ID: ${reading.customerId}',
                          style: AppTheme.bodySmall.copyWith(
                            color: AppTheme.textSecondary,
                          ),
                        ),
                        const SizedBox(height: AppTheme.spacingXs),
                        Text(
                          reading.readingDate,
                          style: AppTheme.bodyMedium.copyWith(
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  _StatusBadge(status: reading.status),
                ],
              ),
              const Divider(height: AppTheme.spacingLg),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: [
                  _ReadingStat(
                    label: 'Previous',
                    value: reading.previousReading?.toStringAsFixed(2) ?? 'N/A',
                  ),
                  _ReadingStat(
                    label: 'Current',
                    value: reading.currentReading.toStringAsFixed(2),
                    isHighlighted: true,
                  ),
                  _ReadingStat(
                    label: 'Consumption',
                    value: reading.consumption?.toStringAsFixed(2) ?? 'N/A',
                  ),
                ],
              ),
              if (reading.isDirty)
                Padding(
                  padding: const EdgeInsets.only(top: AppTheme.spacingSm),
                  child: Row(
                    children: [
                      Icon(
                        Icons.cloud_off,
                        size: 16,
                        color: AppTheme.warningColor,
                      ),
                      const SizedBox(width: AppTheme.spacingXs),
                      Text(
                        'Pending sync',
                        style: AppTheme.bodySmall.copyWith(
                          color: AppTheme.warningColor,
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  final String status;

  const _StatusBadge({required this.status});

  @override
  Widget build(BuildContext context) {
    Color color;
    String label;

    switch (status) {
      case 'pending':
        color = AppTheme.warningColor;
        label = 'Pending';
        break;
      case 'billed':
        color = AppTheme.successColor;
        label = 'Billed';
        break;
      case 'flagged':
        color = AppTheme.errorColor;
        label = 'Flagged';
        break;
      default:
        color = AppTheme.textSecondary;
        label = status;
    }

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppTheme.spacingSm,
        vertical: AppTheme.spacingXs,
      ),
      decoration: BoxDecoration(
        color: color.withOpacity(0.1),
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      ),
      child: Text(
        label,
        style: AppTheme.bodySmall.copyWith(
          color: color,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

class _ReadingStat extends StatelessWidget {
  final String label;
  final String value;
  final bool isHighlighted;

  const _ReadingStat({
    required this.label,
    required this.value,
    this.isHighlighted = false,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          label,
          style: AppTheme.bodySmall.copyWith(
            color: AppTheme.textSecondary,
          ),
        ),
        const SizedBox(height: AppTheme.spacingXs),
        Text(
          value,
          style: AppTheme.bodyMedium.copyWith(
            fontWeight: isHighlighted ? FontWeight.bold : FontWeight.normal,
            color: isHighlighted ? AppTheme.primaryColor : AppTheme.textPrimary,
          ),
        ),
      ],
    );
  }
}
