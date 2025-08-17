<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: Arial, sans-serif;
            color: #333;
            padding: 20px;
        }
        .email-container {
            background: #ffffff;
            border-radius: 12px;
            max-width: 650px;
            margin: auto;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        .header {
            background: linear-gradient(135deg, #001f3f, #004080);
            color: #ffffff;
            text-align: center;
            padding: 25px;
            font-size: 24px;
            font-weight: bold;
        }
        .status {
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            padding: 15px;
            color: #ffffff;
        }
        .status.approved {
            background-color: #28a745;
        }
        .status.rejected {
            background-color: #FF0000;
        }
        .content {
            padding: 25px;
            line-height: 1.6;
        }
        .content h2 {
            color: #004080;
            font-size: 20px;
            margin-bottom: 15px;
        }
        .details {
            background: #f1f5fb;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        .details p {
            margin: 6px 0;
            font-size: 15px;
        }
        .manager-comment {
            margin-top: 20px;
            background: #fff4f4;
            border-left: 5px solid #FF0000;
            padding: 12px;
            font-style: italic;
            color: #444;
            border-radius: 6px;
        }
        .footer {
            text-align: center;
            background: #001f3f;
            color: #ffffff;
            font-size: 13px;
            padding: 15px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            Leave Status Update
        </div>

        <div class="status {{ $leave->status }}">
            Your leave has been {{ ucfirst($leave->status) }}
        </div>

        <div class="content">
            <h2>Hello {{ $employee->name }} ({{ $employee->employee_id }})</h2>
            <p>Your leave request has been <strong>{{ ucfirst($leave->status) }}</strong> by your manager.</p>

            <div class="details">
                <p><strong>Leave Type:</strong> {{ $leave->leaveType->name }}</p>
                <p><strong>From:</strong> {{ $leave->start_date }}</p>
                <p><strong>To:</strong> {{ $leave->end_date }}</p>
                <p><strong>Session 1:</strong> {{ $leave->session_1 ?? 'N/A' }}</p>
                <p><strong>Session 2:</strong> {{ $leave->session_2 ?? 'N/A' }}</p>
                <p><strong>Reason:</strong> {{ $leave->reason }}</p>
            </div>

            <div class="manager-comment">
                <strong>Manager’s Comment:</strong><br>
                {{ $leave->manager_comment ?? 'No comments provided.' }}
            </div>
        </div>

        <div class="footer">
            © {{ date('Y') }} HR Leave Management System. All rights reserved.
        </div>
    </div>
</body>
</html>
