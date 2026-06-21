import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:palabapay_mobile/core/providers/auth_provider.dart';
import 'package:palabapay_mobile/core/providers/connectivity_provider.dart';
import 'package:palabapay_mobile/core/services/sync_service.dart';
import 'package:palabapay_mobile/core/theme/app_theme.dart';
import 'package:palabapay_mobile/features/customers/screens/customer_list_screen.dart';
import 'package:palabapay_mobile/features/meter_readings/screens/meter_reading_list_screen.dart';
import 'package:palabapay_mobile/features/bills/screens/bill_list_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _selectedIndex = 0;

  final List<Widget> _screens = [
    const DashboardTab(),
    const CustomerListScreen(),
    const MeterReadingListScreen(),
    const BillListScreen(),
  ];

  @override
  void initState() {
    super.initState();
    // Check sync status on load
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<SyncService>().checkSyncStatus();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Palabapay'),
        actions: [
          // Sync Button
          Consumer<SyncService>(
            builder: (context, syncService, _) {
              return IconButton(
                icon: syncService.isSyncing
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                        ),
                      )
                    : const Icon(Icons.sync),
                onPressed: syncService.isSyncing
                    ? null
                    : () async {
                        final success = await syncService.sync();
                        if (success && mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Sync completed successfully')),
                          );
                        } else if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(syncService.syncStatus ?? 'Sync failed')),
                          );
                        }
                      },
                tooltip: 'Sync Data',
              );
            },
          ),
          // Logout Button
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () => _showLogoutDialog(),
            tooltip: 'Logout',
          ),
        ],
      ),
      body: IndexedStack(
        index: _selectedIndex,
        children: _screens,
      ),
      bottomNavigationBar: Consumer<ConnectivityProvider>(
        builder: (context, connectivityProvider, _) {
          return Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Offline Indicator Banner
              if (connectivityProvider.isOffline)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(
                    vertical: AppTheme.spacingSm,
                    horizontal: AppTheme.spacingMd,
                  ),
                  color: AppTheme.warningColor,
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(
                        Icons.wifi_off,
                        size: 16,
                        color: Colors.white,
                      ),
                      const SizedBox(width: AppTheme.spacingSm),
                      Text(
                        'Offline Mode - Changes will sync when connected',
                        style: AppTheme.bodySmall.copyWith(
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
              // Bottom Navigation Bar
              BottomNavigationBar(
                currentIndex: _selectedIndex,
                onTap: (index) {
                  setState(() {
                    _selectedIndex = index;
                  });
                },
                type: BottomNavigationBarType.fixed,
                items: const [
                  BottomNavigationBarItem(
                    icon: Icon(Icons.dashboard_outlined),
                    activeIcon: Icon(Icons.dashboard),
                    label: 'Dashboard',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.people_outline),
                    activeIcon: Icon(Icons.people),
                    label: 'Customers',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.speed_outlined),
                    activeIcon: Icon(Icons.speed),
                    label: 'Readings',
                  ),
                  BottomNavigationBarItem(
                    icon: Icon(Icons.receipt_long_outlined),
                    activeIcon: Icon(Icons.receipt_long),
                    label: 'Bills',
                  ),
                ],
              ),
            ],
          );
        },
      ),
    );
  }

  void _showLogoutDialog() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Logout'),
        content: const Text('Are you sure you want to logout?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(context);
              context.read<AuthProvider>().logout();
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.errorColor,
            ),
            child: const Text('Logout'),
          ),
        ],
      ),
    );
  }
}

class DashboardTab extends StatelessWidget {
  const DashboardTab({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<AuthProvider>(
      builder: (context, authProvider, _) {
        return Consumer<SyncService>(
          builder: (context, syncService, _) {
            return Consumer<ConnectivityProvider>(
              builder: (context, connectivityProvider, _) {
                return SingleChildScrollView(
                  padding: const EdgeInsets.all(AppTheme.spacingLg),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Welcome Message
                      Text(
                        'Welcome, ${authProvider.user?.name ?? "User"}!',
                        style: AppTheme.heading2,
                      ),
                      const SizedBox(height: AppTheme.spacingSm),
                      Text(
                        'Water Utility Billing System',
                        style: AppTheme.bodyMedium.copyWith(
                          color: AppTheme.textSecondary,
                        ),
                      ),
                      const SizedBox(height: AppTheme.spacingXl),

                      // Sync Status Card
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(AppTheme.spacingMd),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Icon(
                                    connectivityProvider.isOnline
                                        ? Icons.cloud_done
                                        : Icons.cloud_off,
                                    color: connectivityProvider.isOnline
                                        ? AppTheme.successColor
                                        : AppTheme.warningColor,
                                  ),
                                  const SizedBox(width: AppTheme.spacingSm),
                                  Text(
                                    connectivityProvider.isOnline
                                        ? 'Online'
                                        : 'Offline',
                                    style: AppTheme.heading3,
                                  ),
                                ],
                              ),
                              const SizedBox(height: AppTheme.spacingMd),
                              if (syncService.lastSyncTime != null)
                                Text(
                                  'Last sync: ${_formatDateTime(syncService.lastSyncTime!)}',
                                  style: AppTheme.bodySmall,
                                ),
                              if (syncService.isSyncing)
                                const Padding(
                                  padding: EdgeInsets.only(top: AppTheme.spacingSm),
                                  child: LinearProgressIndicator(),
                                ),
                              if (syncService.pendingUploads > 0 ||
                                  syncService.pendingDownloads > 0)
                                Padding(
                                  padding: const EdgeInsets.only(top: AppTheme.spacingSm),
                                  child: Text(
                                    'Pending: ${syncService.pendingUploads} uploads, ${syncService.pendingDownloads} downloads',
                                    style: AppTheme.bodySmall.copyWith(
                                      color: AppTheme.warningColor,
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: AppTheme.spacingLg),

                      // Quick Actions Grid
                      Text(
                        'Quick Actions',
                        style: AppTheme.heading3,
                      ),
                      const SizedBox(height: AppTheme.spacingMd),
                      GridView.count(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        crossAxisCount: 2,
                        mainAxisSpacing: AppTheme.spacingMd,
                        crossAxisSpacing: AppTheme.spacingMd,
                        children: [
                          _QuickActionCard(
                            icon: Icons.person_add,
                            label: 'Add Customer',
                            color: AppTheme.primaryColor,
                            onTap: () {
                              // Navigate to add customer
                            },
                          ),
                          _QuickActionCard(
                            icon: Icons.edit_note,
                            label: 'New Reading',
                            color: AppTheme.successColor,
                            onTap: () {
                              // Navigate to new reading
                            },
                          ),
                          _QuickActionCard(
                            icon: Icons.receipt,
                            label: 'View Bills',
                            color: AppTheme.warningColor,
                            onTap: () {
                              // Navigate to bills
                            },
                          ),
                          _QuickActionCard(
                            icon: Icons.sync,
                            label: 'Sync Now',
                            color: AppTheme.secondaryColor,
                            onTap: () async {
                              final success = await syncService.sync();
                              if (context.mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(success
                                        ? 'Sync completed'
                                        : 'Sync failed'),
                                  ),
                                );
                              }
                            },
                          ),
                        ],
                      ),
                    ],
                  ),
                );
              },
            );
          },
        );
      },
    );
  }

  String _formatDateTime(DateTime dateTime) {
    final now = DateTime.now();
    final difference = now.difference(dateTime);

    if (difference.inMinutes < 1) {
      return 'Just now';
    } else if (difference.inMinutes < 60) {
      return '${difference.inMinutes} minutes ago';
    } else if (difference.inHours < 24) {
      return '${difference.inHours} hours ago';
    } else {
      return '${difference.inDays} days ago';
    }
  }
}

class _QuickActionCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _QuickActionCard({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        child: Padding(
          padding: const EdgeInsets.all(AppTheme.spacingMd),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(AppTheme.spacingMd),
                decoration: BoxDecoration(
                  color: color.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                ),
                child: Icon(
                  icon,
                  color: color,
                  size: 32,
                ),
              ),
              const SizedBox(height: AppTheme.spacingSm),
              Text(
                label,
                style: AppTheme.bodySmall.copyWith(
                  fontWeight: FontWeight.w600,
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
