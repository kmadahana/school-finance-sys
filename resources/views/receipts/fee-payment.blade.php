<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $income->reference ?? $income->id }} — {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; color: #18181b; margin: 0; background: #f4f4f5; }
        .sheet { max-width: 640px; margin: 24px auto; background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; padding: 32px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #059669; padding-bottom: 16px; margin-bottom: 24px; }
        .school { font-size: 20px; font-weight: 700; }
        .muted { color: #71717a; font-size: 13px; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 18px; letter-spacing: .04em; text-transform: uppercase; color: #059669; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 24px; }
        td { padding: 8px 0; font-size: 14px; vertical-align: top; }
        td.label { color: #71717a; width: 42%; }
        td.val { font-weight: 600; text-align: right; }
        .amount-box { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .amount-box .big { font-size: 26px; font-weight: 700; color: #047857; }
        .balance { display: flex; justify-content: space-between; font-size: 14px; padding-top: 12px; border-top: 1px dashed #d4d4d8; }
        .foot { margin-top: 28px; font-size: 12px; color: #a1a1aa; text-align: center; }
        .actions { max-width: 640px; margin: 0 auto 8px; text-align: right; }
        .btn { font: inherit; background: #059669; color: #fff; border: 0; padding: 8px 16px; border-radius: 8px; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .sheet { border: 0; margin: 0; max-width: none; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions"><button class="btn" onclick="window.print()">Print</button></div>

    <div class="sheet">
        <div class="head">
            <div>
                <div class="school">{{ config('app.name') }}</div>
                <div class="muted">Official fee payment receipt</div>
            </div>
            <div class="title">
                <h1>Receipt</h1>
                <div class="muted">No. {{ $income->reference ?? str_pad((string) $income->id, 6, '0', STR_PAD_LEFT) }}</div>
            </div>
        </div>

        <table>
            <tr><td class="label">Received from</td><td class="val">{{ $income->payer_name ?? $student->name }}</td></tr>
            <tr><td class="label">Student</td><td class="val">{{ $student->name }} ({{ $student->admission_number }})</td></tr>
            <tr><td class="label">Class</td><td class="val">{{ $student->form }}{{ $student->stream ? ' '.$student->stream : '' }}</td></tr>
            <tr><td class="label">Term</td><td class="val">{{ $income->term ? $income->term->name.' '.$income->term->year : '—' }}</td></tr>
            <tr><td class="label">Method / reference</td><td class="val">{{ ucfirst($income->source->value) }}{{ $income->reference ? ' · '.$income->reference : '' }}</td></tr>
            <tr><td class="label">Date</td><td class="val">{{ ($income->paid_at ?? $income->created_at)->format('d M Y, H:i') }}</td></tr>
        </table>

        <div class="amount-box">
            <span class="muted">Amount received</span>
            <span class="big">KES {{ number_format((float) $income->amount, 2) }}</span>
        </div>

        <div class="balance">
            <span class="muted">Balance after this payment</span>
            <strong>KES {{ number_format($runningBalance, 2) }}</strong>
        </div>

        <div class="foot">
            Generated {{ now()->format('d M Y, H:i') }} · {{ config('app.name') }}. This is a computer-generated receipt.
        </div>
    </div>
</body>
</html>
