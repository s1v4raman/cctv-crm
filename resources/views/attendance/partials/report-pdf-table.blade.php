<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 14px; }
        .header { border-bottom: 2px solid #1e293b; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; }
        .sub { font-size: 10px; color: #475569; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 8px; text-transform: uppercase; color: #334155; }
        .center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .st-present { color: #047857; font-weight: bold; }
        .st-late { color: #b45309; font-weight: bold; }
        .st-half { color: #0369a1; font-weight: bold; }
        .st-leave { color: #6d28d9; font-weight: bold; }
        .st-absent { color: #be123c; font-weight: bold; }
        .st-unmarked { color: #64748b; }
        .footer { margin-top: 10px; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $reportTitle }} &mdash; {{ ucfirst($period) }}</div>
        <div class="sub">Period: {{ $periodLabel }} &bull; Total Entries: {{ count($reportRows) }} &bull; Generated: {{ now('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 36px;">S.No</th>
                <th style="width: 82px;">Date</th>
                <th>Name</th>
                <th style="width: 72px;">Emp No</th>
                <th>Designation</th>
                <th style="width: 76px;">Status</th>
                <th style="width: 72px;">Time In</th>
                <th style="width: 72px;">Time Out</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportRows as $idx => $row)
                @php
                    $stCls = match(strtolower($row['status'])) {
                        'present' => 'st-present',
                        'late' => 'st-late',
                        'half day' => 'st-half',
                        'on leave' => 'st-leave',
                        'absent' => 'st-absent',
                        default => 'st-unmarked',
                    };
                @endphp
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="mono">{{ $row['date'] }}</td>
                    <td><strong>{{ $row['name'] }}</strong></td>
                    <td class="mono">{{ $row['emp_no'] }}</td>
                    <td>{{ $row['designation'] }}</td>
                    <td class="{{ $stCls }}">{{ $row['status'] }}</td>
                    <td class="mono">{{ $row['time_in'] }}</td>
                    <td class="mono">{{ $row['time_out'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">No attendance records found for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Precision IT Systems &bull; Attendance Report ({{ ucfirst($period) }})
    </div>
</body>
</html>
