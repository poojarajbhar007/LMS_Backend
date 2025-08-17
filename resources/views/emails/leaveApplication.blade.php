<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $leaveRequest->leave_type }} Application</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: #1f2937;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #FF0000 0%, #1f2937 100%);
            color: #ffffff;
            padding: 25px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
        }
        .header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .content {
            padding: 30px 25px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 20px;
            color: #1f2937;
        }
        .notification-info {
            background-color: #fff5f5;
            border-left: 4px solid #FF0000;
            padding: 20px;
            margin: 20px 0;
            border-radius: 0 8px 8px 0;
        }
        .employee-name {
            font-weight: bold;
            color: #1f2937;
        }
        .leave-details {
            margin: 15px 0;
            padding: 15px;
            background-color: #f9fafb;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            flex-wrap: wrap;
        }
        .detail-label {
            font-weight: 600;
            color: #1f2937;
            min-width: 100px;
        }
        .detail-value {
            color: #FF0000;
            font-weight: 600;
            flex: 1;
            text-align: right;
        }
        .reason-section {
            margin: 20px 0;
        }
        .reason-text {
            background-color: #f0f4f8;
            padding: 15px;
            border-radius: 6px;
            border-left: 3px solid #1f2937;
            font-style: italic;
            margin-top: 10px;
            color: #1f2937;
        }
        .review-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 10px 20px;
            background: #FF0000;
            color: #ffffff;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }
        .footer {
            background-color: #1f2937;
            color: #ffffff;
            padding: 20px;
            text-align: center;
        }
        .footer p {
            margin: 0;
            font-size: 14px;
        }
        .company-name {
            font-weight: 600;
            color: #FF0000;
        }
        @media only screen and (max-width: 600px) {
            .email-container {
                margin: 10px;
                border-radius: 0;
            }
            .content {
                padding: 20px 15px;
            }
            .header {
                padding: 20px 15px;
            }
            .detail-row {
                flex-direction: column;
            }
            .detail-value {
                text-align: left;
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <h1>{{ $leaveRequest->leave_type }} Application</h1>
            <p>{{ $employee->name }} ({{ $employee->employee_id }}) has applied for leave</p>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                Hi {{ $recipientName ?? 'Team Member' }},
            </div>

            <div class="notification-info">
                <p>
                    <span class="employee-name">{{ $employee->name }}</span> has requested 
                    <strong>{{ $leaveRequest->leave_type }}</strong> leave. Please see details below:
                </p>
            </div>

            <div class="leave-details">
                <div class="detail-row">
                    <span class="detail-label">Start Date:</span>
                    <span class="detail-value">{{ $startDateFormatted }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">End Date:</span>
                    <span class="detail-value">{{ $endDateFormatted }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Days:</span>
                    <span class="detail-value">{{ $leaveRequest->days_requested }}</span>
                </div>
            </div>

            <div class="reason-section">
                <strong>Reason:</strong>
                <div class="reason-text">
                    {{ $leaveRequest->reason }}
                </div>
            </div>

            {{-- Show review button only to manager --}}
            @if(isset($manager) && $manager->id === $leaveRequest->assigning_manager)
                <p>
                    <a href="{{ $reviewUrl }}" class="review-btn">Review Leave Request</a>
                </p>
            @endif

            <p style="margin-top: 25px; color: #1f2937;">
                This email is for your information regarding {{ $employee->name }}'s leave schedule.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>
                Best regards,<br>
                <span class="company-name">{{ $companyName }} Leave Management System</span>
            </p>
        </div>
    </div>
</body>
</html>
