<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #faf9f6; color: #4a3b32; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 30px; border-radius: 12px; border: 1px solid #eaddcf; }
        .header { text-align: center; border-bottom: 2px solid #f5f0eb; padding-bottom: 20px; margin-bottom: 20px; }
        .title { color: #3e2723; font-size: 24px; font-weight: bold; margin: 0; }
        .content { font-size: 16px; line-height: 1.6; color: #5d4037; }
        .status-box { background-color: #fdfbf9; border-left: 4px solid #8d6e63; padding: 15px; margin: 20px 0; font-weight: bold; font-size: 18px; color: #3e2723; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #a1887f; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="title">CloudSeating</h1>
        </div>
        
        <div class="content">
            <p>Salutare, <strong>{{ $order->customer_name ?? ($order->user->name ?? 'Client') }}</strong>!</p>
            
            <p>Te informăm că statusul comenzii tale cu numărul <strong>#{{ $order->id }}</strong> a fost actualizat.</p>
            
            <div class="status-box">
                Noul status: {{ $statusMessage }}
            </div>
            
            <p>Valoarea totală a comenzii: <strong>{{ $order->total_amount }} RON</strong></p>
            
            <p>Îți mulțumim că ai ales CloudSeating! Dacă ai întrebări, nu ezita să ne contactezi.</p>
        </div>
        
        <div class="footer">
            &copy; {{ date('Y') }} CloudSeating. Toate drepturile rezervate.
        </div>
    </div>
</body>
</html>