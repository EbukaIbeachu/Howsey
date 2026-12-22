<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Account Information - {{ $displayName }}</title>
    @php
        $brandName = $branding['app_name'] ?? optional($company)->name ?? config('app.name', 'HOWSEY');
        $brandColor = $branding['primary_color'] ?? '#7c3aed';
        $supportEmail = $branding['support_email'] ?? null;
        $loginUrl = $branding['company_login_url'] ?? url('/login');
        $registerUrl = $variant === 'tenant'
            ? ($branding['company_tenant_register_url'] ?? $loginUrl)
            : ($branding['company_staff_register_url'] ?? $loginUrl);
    @endphp
    <style>
        @page {
            margin: 20mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #1f2937;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid {{ $brandColor }};
            padding-bottom: 14px;
            margin-bottom: 22px;
        }
        .logo {
            max-height: 56px;
            max-width: 150px;
        }
        .brand-name {
            font-size: 20px;
            font-weight: bold;
            color: {{ $brandColor }};
            margin: 0;
        }
        .doc-title {
            font-size: 12px;
            color: #6b7280;
            margin: 3px 0 0;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: {{ $brandColor }};
            margin: 22px 0 8px;
        }
        .account-id {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 15px;
            font-weight: bold;
            color: #111827;
            background: #f5f3ff;
            border: 1px dashed {{ $brandColor }};
            padding: 12px 14px;
            word-wrap: break-word;
        }
        table.details {
            width: 100%;
            border-collapse: collapse;
        }
        table.details td {
            border: 1px solid #e5e7eb;
            padding: 9px 12px;
            vertical-align: top;
        }
        table.details td.label {
            width: 38%;
            background: #f8fafc;
            color: #4b5563;
            font-weight: bold;
        }
        .note {
            margin-top: 24px;
            border: 1px solid #fde68a;
            background: #fffbeb;
            padding: 14px 16px;
        }
        .note h4 {
            margin: 0 0 8px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #92400e;
        }
        .note ul {
            margin: 8px 0 0 16px;
            padding: 0;
        }
        .note li {
            margin-bottom: 5px;
            word-wrap: break-word;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
        .footer {
            margin-top: 26px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 10px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="header">
        <table width="100%">
            <tr>
                @if($logoPath)
                    <td width="72" style="vertical-align: middle;">
                        <img src="{{ $logoPath }}" alt="{{ $brandName }}" class="logo">
                    </td>
                @endif
                <td style="vertical-align: middle;">
                    <p class="brand-name">{{ $brandName }}</p>
                    <p class="doc-title">
                        {{ $variant === 'tenant' ? 'Tenant Account &amp; Tenancy Information' : 'Staff Account Information' }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Account Access</div>
    <div class="account-id">{{ $accountId ?: 'Not available' }}</div>
    <p style="margin: 10px 0 0; color: #4b5563;">
        This is your <strong>Account ID</strong>. Use it together with your password to sign in.
    </p>

    <div class="section-title">Account Details</div>
    <table class="details">
        <tr>
            <td class="label">Full Name</td>
            <td>{{ $displayName }}</td>
        </tr>
        <tr>
            <td class="label">Account ID (Email)</td>
            <td class="mono">{{ $accountId ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Role</td>
            <td>{{ $roleLabel }}</td>
        </tr>
        <tr>
            <td class="label">Account Status</td>
            <td>{{ $accountStatus }}</td>
        </tr>
        @if($phone)
            <tr>
                <td class="label">Phone</td>
                <td>{{ $phone }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Workspace</td>
            <td>{{ $brandName }}</td>
        </tr>
    </table>

    @if($variant === 'tenant')
        <div class="section-title">Tenancy Details</div>
        <table class="details">
            <tr>
                <td class="label">Building</td>
                <td>{{ optional($building)->name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Unit</td>
                <td>{{ optional($unit)->unit_number ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Tenancy Start</td>
                <td>{{ $rent && $rent->start_date ? $rent->start_date->format('F d, Y') : '—' }}</td>
            </tr>
            <tr>
                <td class="label">Tenancy End</td>
                <td>{{ $rent && $rent->end_date ? $rent->end_date->format('F d, Y') : ($rent ? 'Ongoing' : '—') }}</td>
            </tr>
            <tr>
                <td class="label">Rent</td>
                <td>{{ $rent ? $rent->rent_amount_label.': N'.number_format((float) $rent->annual_amount, 2) : '—' }}</td>
            </tr>
            <tr>
                <td class="label">Payment Due</td>
                <td>{{ $rent ? $rent->due_schedule_label : '—' }}</td>
            </tr>
            <tr>
                <td class="label">Next Due Date</td>
                <td>{{ $rent && $rent->next_due_date ? $rent->next_due_date->format('F d, Y') : '—' }}</td>
            </tr>
        </table>
    @endif

    <div class="note">
        <h4>Keep this information private</h4>
        <p style="margin: 0;">
            Please keep this document safe and do not share your Account ID or password with anyone.
            {{ $variant === 'tenant'
                ? 'Use these same details to register (if you have not registered yet) and to sign in to your tenant account.'
                : 'Use these same details to sign in to your staff account.' }}
        </p>
        <p style="margin: 8px 0 0;">
            <strong>Your password is not included in this document for security reasons.</strong>
        </p>
        <ul>
            <li>Sign in: <span class="mono">{{ $loginUrl }}</span></li>
            <li>{{ $variant === 'tenant' ? 'Register' : 'Staff registration' }}: <span class="mono">{{ $registerUrl }}</span></li>
            @if($supportEmail)
                <li>Help &amp; support: <span class="mono">{{ $supportEmail }}</span></li>
            @endif
        </ul>
    </div>

    <div class="footer">
        Generated on {{ $generatedAt }} by {{ $generatedBy }}. {{ $brandName }} &mdash; HOWSEY Property Management.
    </div>
</body>
</html>
