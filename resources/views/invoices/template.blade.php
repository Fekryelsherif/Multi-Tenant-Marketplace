<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .section { margin-bottom: 25px; }
        .title { font-size: 20px; font-weight: bold; margin-bottom: 10px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; font-size: 14px; }
        .table th { background: #f7f7f7; }
        .footer { margin-top: 40px; text-align: center; font-size: 13px; color: #555; }
    </style>
</head>
<body>

    <div class="header">
        <h2>Invoice</h2>
        <p>{{ $invoice->number }}</p>
    </div>

    <div class="section">
        <div class="title">Tenant Information</div>
        <p><strong>Tenant ID:</strong> {{ $invoice->tenant_id }}</p>
        <p><strong>Issued At:</strong> {{ $invoice->issued_at }}</p>
    </div>

    <div class="section">
        <div class="title">Invoice Details</div>
        <table class="table">
            <tr>
                <th>Type</th>
                <td>{{ ucfirst($invoice->type) }}</td>
            </tr>

            @if($invoice->order)
                <tr>
                    <th>Order ID</th>
                    <td>{{ $invoice->order->id }}</td>
                </tr>
                <tr>
                    <th>Customer</th>
                    <td>{{ $invoice->order->customer->name ?? 'N/A' }}</td>
                </tr>
            @endif

            @if($invoice->subscription)
                <tr>
                    <th>Subscription ID</th>
                    <td>{{ $invoice->subscription->id }}</td>
                </tr>
            @endif

            <tr>
                <th>Amount</th>
                <td>{{ number_format($invoice->amount, 2) }} {{ $invoice->currency }}</td>
            </tr>

            <tr>
                <th>Status</th>
                <td>{{ ucfirst($invoice->status) }}</td>
            </tr>
        </table>
    </div>

    @if($invoice->metadata)
    <div class="section">
        <div class="title">Additional Details</div>
        <pre>{{ json_encode($invoice->metadata, JSON_PRETTY_PRINT) }}</pre>
    </div>
    @endif

    <div class="footer">
        <p>Generated automatically — {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

</body>
</html>
