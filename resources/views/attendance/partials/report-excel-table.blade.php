<html>
<head>
    <meta charset="UTF-8">
</head>
<body>
    <table border="1" cellspacing="0" cellpadding="4">
        <tr>
            <th colspan="8" style="font-size:14px; font-weight:bold; background:#e2e8f0; text-align:left;">
                {{ $reportTitle }} ({{ ucfirst($period) }}) - {{ $periodLabel }}
            </th>
        </tr>
        <tr style="font-weight:bold; background:#f1f5f9;">
            <th>S.No</th>
            <th>Date</th>
            <th>Name</th>
            <th>Emp No</th>
            <th>Designation</th>
            <th>Status</th>
            <th>Time In</th>
            <th>Time Out</th>
        </tr>
        @foreach($reportRows as $idx => $row)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['emp_no'] }}</td>
                <td>{{ $row['designation'] }}</td>
                <td>{{ $row['status'] }}</td>
                <td>{{ $row['time_in'] }}</td>
                <td>{{ $row['time_out'] }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
