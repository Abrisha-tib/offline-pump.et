<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class AuditExportService
{
    public function exportToCsv(Builder $query, array $columns = []): string
    {
        $logs = $query->with(['user', 'biller'])->get();
        
        $defaultColumns = [
            'id',
            'created_at',
            'user_name',
            'biller_name',
            'action',
            'severity',
            'auditable_type',
            'auditable_id',
            'ip',
        ];
        
        $columns = empty($columns) ? $defaultColumns : $columns;
        
        $filename = 'audit_logs_' . now()->format('Y-m-d_His') . '.csv';
        $path = 'exports/' . $filename;
        
        $handle = fopen(storage_path('app/' . $path), 'w');
        
        // Write header
        fputcsv($handle, $this->formatHeaders($columns));
        
        // Write data
        foreach ($logs as $log) {
            $row = [];
            foreach ($columns as $column) {
                $row[] = $this->getColumnValue($log, $column);
            }
            fputcsv($handle, $row);
        }
        
        fclose($handle);
        
        return $path;
    }

    public function exportToPdf(Builder $query, array $options = []): string
    {
        $logs = $query->with(['user', 'biller'])->get();
        
        $filename = 'audit_logs_' . now()->format('Y-m-d_His') . '.pdf';
        $path = 'exports/' . $filename;
        
        $pdf = Pdf::loadView('super.audits.export-pdf', [
            'logs' => $logs,
            'title' => $options['title'] ?? 'Audit Log Report',
            'generated_at' => now(),
            'filters' => $options['filters'] ?? [],
        ]);
        
        $pdf->save(storage_path('app/' . $path));
        
        return $path;
    }

    public function exportToExcel(Builder $query): string
    {
        // This requires PhpSpreadsheet or Laravel Excel
        // For now, we'll use CSV as a fallback
        return $this->exportToCsv($query);
    }

    public function exportToJson(Builder $query): string
    {
        $logs = $query->with(['user', 'biller'])->get();
        
        $filename = 'audit_logs_' . now()->format('Y-m-d_His') . '.json';
        $path = 'exports/' . $filename;
        
        $data = $logs->map(function ($log) {
            return [
                'id' => $log->id,
                'timestamp' => $log->created_at->toIso8601String(),
                'user' => [
                    'id' => $log->user_id,
                    'name' => $log->user->name ?? null,
                    'email' => $log->user->email ?? null,
                ],
                'action' => $log->action,
                'action_label' => $log->action_label,
                'severity' => $log->severity,
                'resource' => [
                    'type' => $log->auditable_type,
                    'id' => $log->auditable_id,
                ],
                'ip' => $log->ip,
                'user_agent' => $log->user_agent,
                'device_info' => $log->device_info,
                'geolocation' => $log->geolocation,
                'meta' => $log->meta,
                'checksum' => $log->checksum,
            ];
        });
        
        file_put_contents(storage_path('app/' . $path), json_encode($data, JSON_PRETTY_PRINT));
        
        return $path;
    }

    protected function formatHeaders(array $columns): array
    {
        return array_map(function ($column) {
            return ucwords(str_replace('_', ' ', $column));
        }, $columns);
    }

    protected function getColumnValue(AuditLog $log, string $column): mixed
    {
        return match ($column) {
            'user_name' => $log->user->name ?? 'system',
            'user_email' => $log->user->email ?? '',
            'biller_name' => $log->biller->name ?? '',
            'action_label' => $log->action_label,
            'auditable_type' => $log->auditable_type ? class_basename($log->auditable_type) : '',
            'device_browser' => $log->device_info['browser'] ?? '',
            'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $log->updated_at->format('Y-m-d H:i:s'),
            default => $log->$column ?? '',
        };
    }
}
