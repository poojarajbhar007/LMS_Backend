<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Acelucid Leave Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            line-height: 1.6;
            color: #333;
        }
        
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px 40px;
            text-align: center;
            color: white;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .greeting {
            font-size: 18px;
            margin-bottom: 25px;
            color: #2c3e50;
        }
        
        .intro-text {
            font-size: 16px;
            margin-bottom: 30px;
            color: #555;
        }
        
        .account-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #667eea;
        }
        
        .account-info h3 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding: 8px 0;
        }
        
        .info-item:last-child {
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .info-value {
            font-size: 14px;
            color: #555;
            font-weight: 500;
            background: #e9ecef;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .login-section {
            background: #e8f4fd;
            border-radius: 8px;
            padding: 25px;
            margin: 25px 0;
            text-align: center;
        }
        
        .login-section h3 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .login-button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            margin: 15px 0;
            transition: transform 0.2s ease;
        }
        
        .login-button:hover {
            transform: translateY(-2px);
        }
        
        .steps {
            margin: 20px 0;
            text-align: left;
        }
        
        .step {
            margin-bottom: 10px;
            font-size: 14px;
            color: #555;
            padding-left: 20px;
            position: relative;
        }
        
        .step::before {
            content: counter(step-counter);
            counter-increment: step-counter;
            position: absolute;
            left: 0;
            top: 0;
            background: #667eea;
            color: white;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
        }
        
        .steps {
            counter-reset: step-counter;
        }
        
        .help-section {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
        }
        
        .help-section h3 {
            font-size: 16px;
            color: #856404;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .help-section p {
            font-size: 14px;
            color: #856404;
        }
        
        .help-section a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .footer {
            background: #2c3e50;
            padding: 30px 40px;
            text-align: center;
            color: white;
        }
        
        .footer p {
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .footer .contact {
            font-size: 12px;
            opacity: 0.8;
        }
        
        @media (max-width: 600px) {
            .email-container {
                margin: 10px;
                border-radius: 8px;
            }
            
            .header, .content, .footer {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .info-value {
                align-self: stretch;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <h1>🎉 Welcome to Acelucid!</h1>
            <p>Your Leave Management System Account is Ready</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <div class="greeting">
                Dear {{ $employeeName }},
            </div>
            
            <div class="intro-text">
                We're pleased to inform you that your account has been successfully created in the <strong>Acelucid Leave Management System (LMS)</strong>. You're now ready to efficiently manage your leave requests and track your leave balances.
            </div>
            
            <!-- Account Information -->
            <div class="account-info">
                <h3>📋 Your Account Information</h3>
                <div class="info-item">
                    <span class="info-label">Employee Name:</span>
                    <span class="info-value">{{ $employeeName }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Employee ID:</span>
                    <span class="info-value">{{ $employeeId }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Official Email:</span>
                    <span class="info-value">{{ $companyEmail }}</span>
                </div>
                @if($employee->designation)
                <div class="info-item">
                    <span class="info-label">Designation:</span>
                    <span class="info-value">{{ $employee->designation }}</span>
                </div>
                @endif
                @if($employee->department)
                <div class="info-item">
                    <span class="info-label">Department:</span>
                    <span class="info-value">{{ $employee->department }}</span>
                </div>
                @endif
                @if($employee->joining_date)
                <div class="info-item">
                    <span class="info-label">Joining Date:</span>
                    <span class="info-value">{{ \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') }}</span>
                </div>
                @endif
            </div>
            
            <!-- Login Section -->
            <div class="login-section">
                <h3>🔐 How to Access Your Account</h3>
                
                <a href="https://front-lms.acelucid.com/" class="login-button">
                    🚀 Access LMS Portal
                </a>
                
                <div class="steps">
                    <div class="step">Click the button above to access the LMS portal</div>
                    <div class="step">Select "Sign in with Google"</div>
                    <div class="step">Use your official company email (@acelucid.com) to log in</div>
                    <div class="step">Start managing your leaves efficiently!</div>
                </div>
            </div>
            
            <!-- Help Section -->
            <div class="help-section">
                <h3>💬 Need Help?</h3>
                <p>If you experience any login issues or have questions about the system, please don't hesitate to reach out to our technical support team at <a href="mailto:al.tech@acelucid.com">al.tech@acelucid.com</a></p>
            </div>
            
            <div style="margin-top: 30px; font-size: 16px; color: #2c3e50;">
                We're excited to have you on the platform and look forward to your active engagement in managing your leaves efficiently.
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p><strong>Best regards,</strong></p>
            <p>HR Team</p>
            <p>Acelucid Administrator – Acelucid LMS</p>
            <div class="contact">
                📧 <a href="mailto:lms@acelucid.com" style="color: #74b9ff;">lms@acelucid.com</a>
            </div>
        </div>
    </div>
</body>
</html>