<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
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
            border: 1px solid #e9ecef;
        }
        .header {
            background: linear-gradient(135deg, #FF0000 0%, #9f0505 100%);
            color: #ffffff;
            text-align: center;
            padding: 25px;
            font-size: 24px;
            font-weight: bold;
        }
        .status {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            color: #ffffff;
        }
        .status.approved {
            background-color: #036103;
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

        

        <div class="content">
            Hello {{ $employee->name }} ({{ $employee->employee_id }})
            <p>Your leave request has been:</p>
            <div class="status {{ $leave->status }}">
             {{ ucfirst($leave->status) }}
        </div>
            

            <div class="details">
                <p><strong>Leave Type:</strong> {{ $leave->leaveType->name }}</p>
                <p><strong>From:</strong> {{ $leave->start_date }}</p>
                <p><strong>To:</strong> {{ $leave->end_date }}</p>
                <p><strong>Session 1:</strong> {{ $leave->session_1 ?? 'N/A' }}</p>
                <p><strong>Session 2:</strong> {{ $leave->session_2 ?? 'N/A' }}</p>
                <p><strong>Reason:</strong> {{ $leave->reason }}</p>
            </div>

            <div><br>
                <strong>Manager’s Comment:</strong><br>
                {{ $leave->manager_comment ?? 'No comments provided.' }}
            </div>
             <p class="signature"><strong>Best regards,</strong></p>
            <p class="team">HR Team</p>
            <p class="team">Acelucid Administrator – Acelucid LMS</p>
        </div>

       
    </div>
</body>
</html>
