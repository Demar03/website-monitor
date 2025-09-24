<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Down Alert</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #d32f2f; margin-bottom: 20px;">⚠️ Website Down Alert</h2>
        
        <p>{{ $website->url }} is down!</p>
        
        <div style="background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;">
            <h3 style="margin-top: 0; color: #555;">Details:</h3>
            <ul style="margin: 0; padding-left: 20px;">
                <li><strong>Website:</strong> {{ $website->url }}</li>
                <li><strong>Status:</strong> {{ ucfirst($log->status) }}</li>
                <li><strong>Checked at:</strong> {{ $log->checked_at->format('Y-m-d H:i:s T') }}</li>
                @if($log->http_status_code)
                <li><strong>HTTP Status:</strong> {{ $log->http_status_code }}</li>
                @endif
                @if($log->error_message)
                <li><strong>Error:</strong> {{ $log->error_message }}</li>
                @endif
                @if($log->response_time)
                <li><strong>Response Time:</strong> {{ $log->response_time }}ms</li>
                @endif
            </ul>
        </div>
        
        <p style="color: #666; font-size: 14px; margin-top: 30px;">
            This is an automated notification from your Website Monitoring System.
        </p>
    </div>
</body>
</html>