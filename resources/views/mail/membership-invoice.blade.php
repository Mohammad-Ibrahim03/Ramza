<!doctype html>
<html lang="en">
<body style="margin:0;background:#f4eff7;color:#241b2f;font-family:Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4eff7"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#fff;border-radius:16px;overflow:hidden">
        <tr><td style="padding:24px 28px;background:#241b32;color:#fff">
            <img src="{{ $message->embed(public_path('images/ramza-icon.png')) }}" alt="" width="36" height="36" style="vertical-align:middle">
            <strong style="vertical-align:middle;letter-spacing:2px;margin-left:8px">RAMZA</strong>
            <h1 style="font-size:25px;margin:16px 0 4px">Membership invoice</h1>
            <p style="margin:0;color:#e2ccef">{{ $receipt['number'] }}</p>
        </td></tr>
        <tr><td style="padding:24px 28px;line-height:1.55">
            <p style="margin-top:0">Hi {{ $receipt['name'] }}, your membership payment has been confirmed.</p>
            <p><strong>Plan</strong><br>
                @if($receipt['previous_plan']) {{ $receipt['previous_plan'] }} &rarr; @endif{{ $receipt['plan'] }}
            </p>
            <p><strong>{{ $receipt['previous_plan'] ? 'Upgrade difference paid' : 'Amount paid' }}</strong><br>{{ $receipt['paid'] }}
                @if($receipt['paid_at']) · {{ $receipt['paid_at'] }} @endif</p>
            <p><strong>{{ $receipt['renews'] ? 'Next renewal' : 'Access through' }}</strong><br>
                @if($receipt['renews']) {{ $receipt['monthly'] }} / month · @endif{{ $receipt['period_end'] }}
            </p>
            @if($receipt['benefits'])
                <strong>Included in your plan</strong>
                <ul style="padding-left:20px">@foreach($receipt['benefits'] as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>
            @endif
            @if($receipt['invoice_url'])
                <a href="{{ $receipt['invoice_url'] }}" style="display:inline-block;padding:10px 16px;margin:5px 8px 5px 0;background:#633987;color:#fff;border-radius:8px;text-decoration:none">View Stripe invoice</a>
            @endif
            @if($receipt['pdf_url']) <a href="{{ $receipt['pdf_url'] }}" style="color:#633987">Download PDF</a> @endif
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
