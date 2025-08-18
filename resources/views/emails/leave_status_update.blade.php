<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Status Update</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background-color: #f8f9fc;
            line-height: 1.6;
            color: #374151;
            padding: 20px !important;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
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
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            color: #ffffff;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .status.approved {
            background-color: #10b981;
        }
        
        .status.rejected {
            background-color: #ef4444;
        }
        
        .status.pending {
            background-color: #f59e0b;
        }
        
        .content {
            padding: 25px !important;
            line-height: 1.6;
        }
        
        .greeting {
            font-size: 18px;
            margin-bottom: 15px;
            color: #1f2937;
            font-weight: 600;
        }
        
        .details {
            background-color: #f1f5fb;
            border-radius: 12px;
            padding: 24px;
            margin: 20px 0;
            border: 1px solid #e2e8f0;
            position: relative;
        }
        
        .details::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(135deg, #FF0000 0%, #9f0505 100%);
            border-radius: 2px 0 0 2px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
            min-height: 45px;
        }
        
        .detail-row:last-child {
            margin-bottom: 0;
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            flex-shrink: 0;
            width: 130px;
            text-align: left;
            display: flex;
            align-items: center;
        }
        
        .detail-value {
            font-size: 14px;
            color: #1f2937;
            font-weight: 500;
            background: #ffffff;
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            text-align: left;
            flex: 1;
            margin-left: 20px;
            display: flex;
            align-items: center;
            min-height: 32px;
        }
        
        .manager-comment {
            background-color: #fff4f4;
            border-left: 5px solid #FF0000;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            font-style: italic;
            color: #1f2937;
            line-height: 1.6;
        }
        
        .manager-comment strong {
            font-style: normal;
            color: #374151;
            display: block;
            margin-bottom: 10px;
        }
        
        .signature {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        
        .signature p {
            margin: 4px 0;
            color: #374151;
        }
        
        .team {
            font-size: 14px;
            color: #6b7280;
        }
        
        /* Responsive Design */
        @media only screen and (max-width: 600px) {
            .email-container {
                margin: 10px;
                border-radius: 8px;
            }
            
            .header, .content {
                padding: 20px 15px;
            }
            
            .header {
                font-size: 20px;
            }
            
            .details, .manager-comment {
                padding: 15px;
            }
            
            .detail-row {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
                text-align: left;
                min-height: auto;
            }
            
            .detail-label {
                width: auto;
                min-width: auto;
                justify-content: flex-start;
            }
            
            .detail-value {
                margin-left: 0;
                text-align: left;
                min-width: auto;
            }
            
            .status {
                font-size: 16px;
                padding: 12px;
            }
            
            .greeting {
                font-size: 16px;
            }
        }
        
        @media only screen and (max-width: 480px) {
            .email-container {
                margin: 5px;
            }
            
            .header, .content {
                padding: 15px 12px;
            }
            
            .header {
                font-size: 18px;
            }
        }
        
        /* Print Styles */
        @media print {
            .email-container {
                box-shadow: none;
                border: 1px solid #ccc;
            }
            
            .header {
                background: #FF0000 !important;
                color: white !important;
            }
            
            .status.approved {
                background: #10b981 !important;
                color: white !important;
            }
            
            .status.rejected {
                background: #ef4444 !important;
                color: white !important;
            }
            
            .status.pending {
                background: #f59e0b !important;
                color: white !important;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            Leave Status Update
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                Hello {{ $employee->name }} ({{ $employee->employee_id }})
            </div>
            
            <p style="margin-bottom: 20px;">Your leave request has been:</p>
            
            <div class="status {{ $leave->status }}">
                {{ ucfirst($leave->status) }}
            </div>

            <!-- Leave Details -->
            <div class="details">
                <div class="detail-row">
                    <span class="detail-label">Leave Type:</span>
                    <span class="detail-value">{{ $leave->leaveType->name }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">From:</span>
                    <span class="detail-value">{{ $leave->start_date }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">To:</span>
                    <span class="detail-value">{{ $leave->end_date }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Session 1:</span>
                    <span class="detail-value">{{ $leave->session_1 ?? 'N/A' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Session 2:</span>
                    <span class="detail-value">{{ $leave->session_2 ?? 'N/A' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Reason:</span>
                    <span class="detail-value">{{ $leave->reason }}</span>
                </div>
            </div>

            <!-- Manager Comment -->
            <div class="manager-comment">
                <strong>Manager's Comment:</strong>
                {{ $leave->manager_comment ?? 'No comments provided.' }}
            </div>

            <div class="signature">
                <p><strong>Best regards,</strong></p>
                <p class="team">HR Team</p>
                <p class="team">Acelucid Administrator – Acelucid LMS</p>
            </div>
        </div>
    </div>
</body>
</html>