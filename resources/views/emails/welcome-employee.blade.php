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
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background-color: #f8f9fa;
            line-height: 1.6;
            color: #333333;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e9ecef;
        }
        
        .header {
            background: linear-gradient(135deg, #FF0000 0%, #9f0505 100%); /* Changed to red as per the request */
            padding: 32px;
            text-align: center;
            color: #ffffff;
            position: relative;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            
        }
        
        .header-content {
            position: relative;
            z-index: 1;
        }
        
        .welcome-icon {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            font-size: 24px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            
            letter-spacing: -0.5px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.95;
            font-weight: 400;
        }
        
        .content {
            padding: 40px;
        }
        
        .greeting {
            font-size: 18px;
            margin-bottom: 24px;
            color: #1f2937;
            font-weight: 600;
        }
        
        .intro-text {
            font-size: 16px;
            margin-bottom: 32px;
            color: #4b5563;
            line-height: 1.7;
        }
        
        .intro-text strong {
            color: #1f2937;
            font-weight: 600;
        }
        
        .account-info {
            background-color: transparent;
            border-radius: 12px;
            padding: 28px;
            margin: 28px 0;
            border: 1px solid #e2e8f0;
            position: relative;
        }
        
        .account-info::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
         
        }
        
        .section-title {
            font-size: 18px;
            color: #1f2937;
            margin-bottom: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            
        }
        
        .section-icon {
            width: 20px;
            height: 20px;
        
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            min-height: 50px; /* Ensures consistent height */
        }
        
        .info-item:last-child {
            margin-bottom: 0;
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            flex-shrink: 0;
            width: 140px; /* Fixed width for better alignment */
            text-align: left;
            display: flex;
            align-items: center; /* Vertically centers the label */
        }
        
        .info-value {
            font-size: 14px;
            color: #1f2937;
            font-weight: 500;
            background: #ffffff;
            padding: 8px 12px; /* Increased padding for better vertical alignment */
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            text-align: left; /* Changed from right to left for better readability */
            flex: 1;
            margin-left: 20px;
            display: flex;
            align-items: center; /* Vertically centers the value */
            min-height: 34px; /* Ensures consistent height for value boxes */
        }
        
        .login-section {
            background-color: transparent;
            border-radius: 12px;
            padding: 32px 28px;
            margin: 32px 0;
            text-align: center;
            border: 1px solid #b3b3b3;
        }
        
        .login-button {
            display: inline-block;
            background-color: #FF0000 !important;
            color: #ffffff !important;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            margin: 20px 0;
            border: none;
            cursor: pointer;
            text-decoration: none !important;
        }
        
        .login-button:visited {
            color: #ffffff !important;
        }
        
        .login-button:hover {
            color: #ffffff !important;
            background-color: #cc0000 !important;
        }
        
        .login-button:active {
            color: #ffffff !important;
        }
        
        .button-icon {
            display: inline-block;
            margin-right: 8px;
            font-size: 16px;
        }
        
        .steps {
            margin: 24px 0;
            text-align: left;
            counter-reset: step-counter;
        }
        
        .step {
            margin-bottom: 12px;
            font-size: 14px;
            color: #4b5563;
            padding-left: 32px;
            position: relative;
            line-height: 1.6;
        }
        
        .step::before {
            content: counter(step-counter);
            counter-increment: step-counter;
            position: absolute;
            left: 0;
            top: 2px;
            background-color: #FF0000 ;
            color: #ffffff;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
        }
        
        .help-section {
            background-color: #fff5df; ;
            border: 1px solid #b3b3b3;
            border-radius: 12px;
            padding: 24px;
            margin: 28px 0;
        }
        
        .help-section .section-title {
            color: #1f2937;
            margin-bottom: 12px;
        }
        
        .help-section .section-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .help-section p {
            font-size: 14px;
            color: #1f2937;;
            line-height: 1.6;
        }
        
        .help-section a {
            color: #1509fa;
            text-decoration: none;
            font-weight: 600;
        }
        
        .help-section a:hover {
            text-decoration: underline;
        }
        
        .closing-message {
            margin-top: 32px;
            margin-bottom: 32px;
            font-size: 16px;
            color: #1f2937;
            line-height: 1.7;
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
            border-left: 4px solid #1f2937;
        }
        
       
        
        .email-icon {
            display: inline-block;
            margin-right: 6px;
            font-size: 12px;
        }
        
        /* Responsive Design */
        @media only screen and (max-width: 600px) {
            .email-container {
                margin: 10px;
                border-radius: 8px;
            }
            
            .header, .content, .footer {
                padding: 24px 20px;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .header p {
                font-size: 14px;
            }
            
            .account-info, .login-section, .help-section {
                padding: 20px;
            }
            
            .info-item {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
                text-align: left;
                min-height: auto;
            }
            
            .info-label {
                width: auto;
                min-width: auto;
                justify-content: flex-start;
            }
            
            .info-value {
                margin-left: 0;
                text-align: left;
                min-width: auto;
            }
            
            .login-button {
                display: block;
                width: 100%;
                padding: 16px;
                font-size: 15px;
                color: #ffffff !important;
            }
            
            .section-title {
                font-size: 16px;
            }
            
            .greeting {
                font-size: 16px;
            }
            
            .intro-text, .closing-message {
                font-size: 14px;
            }
        }
        
        @media only screen and (max-width: 480px) {
            .email-container {
                margin: 5px;
            }
            
            .header, .content, .footer {
                padding: 20px 16px;
            }
            
            .welcome-icon {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
            
            .step {
                padding-left: 28px;
                font-size: 13px;
            }
            
            .step::before {
                width: 20px;
                height: 20px;
                font-size: 11px;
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
            
            .login-button {
                background: #FF0000 !important;
                color: white !important;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <h1>Welcome to Acelucid!</h1>
                <p>Your Leave Management System Account is Ready</p>
            </div>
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
                <h3 class="section-title">
                   
                    Your Account Information
                </h3>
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
                <h3 class="section-title">
                    
                    How to Access Your Account
                </h3>
                
                
                
                <div class="steps">
                    <div class="step">Click the button below to access the LMS portal</div>
                    <div class="step">Select "Sign in with Google"</div>
                    <div class="step">Use your official company email (@acelucid.com) to log in</div>
                    <div class="step">Start managing your leaves efficiently!</div>
                </div>
                <a href="https://front-lms.acelucid.com/" class="login-button">
                    Access LMS Portal
                </a>
            </div>
            
            <!-- Help Section -->
            <div class="help-section">
                <h3 class="section-title">
                    Need Help?
                </h3>
                <p>If you experience any login issues or have questions about the system, please don't hesitate to reach out to our technical support team at <a href="mailto:al.tech@acelucid.com">al.tech@acelucid.com</a></p>
            </div>
            
            <div class="closing-message">
                We're excited to have you on the platform and look forward to your active engagement in managing your leaves efficiently.
            </div>

            <p class="signature"><strong>Best regards,</strong></p>
            <p class="team">HR Team</p>
            <p class="team">Acelucid Administrator – Acelucid LMS</p>
            
        </div>
        
        
    </div>
</body>
</html>