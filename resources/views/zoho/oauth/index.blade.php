<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zoho Desk Connection</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Zoho Desk Connection</h1>
                    <p class="text-gray-600">Connect your application to Zoho Desk for automatic ticket creation</p>
                </div>

                @if(session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="mb-8">
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Connection Status</h3>
                            <p class="text-sm text-gray-600">
                                @if($isConnected)
                                    ✅ Connected to Zoho Desk
                                @else
                                    ❌ Not connected to Zoho Desk
                                @endif
                            </p>
                        </div>
                        <div class="flex space-x-3">
                            @if($isConnected)
                                <form action="{{ route('zoho.oauth.disconnect') }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                                        Disconnect
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('zoho.oauth.authorize') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                    Connect to Zoho
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                @if($token)
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-medium text-blue-900 mb-4">Connection Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="font-medium text-blue-800">Organization ID:</span>
                                <span class="text-blue-700">{{ $token->org_id ?? 'Not set' }}</span>
                            </div>
                            <div>
                                <span class="font-medium text-blue-800">Expires At:</span>
                                <span class="text-blue-700">{{ $token->expires_at ? $token->expires_at->format('Y-m-d H:i:s') : 'Never' }}</span>
                            </div>
                            <div>
                                <span class="font-medium text-blue-800">Status:</span>
                                <span class="text-blue-700">
                                    @if($token->isExpired())
                                        <span class="text-red-600">Expired</span>
                                    @else
                                        <span class="text-green-600">Active</span>
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="font-medium text-blue-800">Last Updated:</span>
                                <span class="text-blue-700">{{ $token->updated_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                    <h3 class="text-lg font-medium text-yellow-900 mb-4">Setup Instructions</h3>
                    <div class="text-sm text-yellow-800 space-y-2">
                        <p><strong>1.</strong> Make sure you have created a Zoho Self Client in the <a href="https://api-console.zoho.com/" target="_blank" class="underline">Zoho Developer Console</a></p>
                        <p><strong>2.</strong> Set the following environment variables in your .env file:</p>
                        <div class="bg-white p-3 rounded font-mono text-xs">
                            ZOHO_CLIENT_ID=your_client_id<br>
                            ZOHO_CLIENT_SECRET=your_client_secret
                        </div>
                        <p><strong>3.</strong> Click "Connect to Zoho" to authorize the application</p>
                        <p><strong>4.</strong> The system will automatically store your tokens securely in the database</p>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <a href="/" class="text-blue-600 hover:text-blue-800 underline">
                        ← Back to Application
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh status every 30 seconds
        setInterval(function() {
            fetch('/api/zoho/oauth/status')
                .then(response => response.json())
                .then(data => {
                    // Update status display if needed

                })
                .catch(error => console.error('Error fetching status:', error));
        }, 30000);
    </script>
</body>
</html> 