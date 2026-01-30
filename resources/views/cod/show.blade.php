<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 12px; }
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
        }
        .label {
            border: 2px solid #000;
            padding: 8px;
        }
        .row {
            display: table;
            width: 100%;
        }
        .col {
            display: table-cell;
            vertical-align: top;
        }
        .box {
            border: 1px solid #000;
            padding: 6px;
            margin-top: 6px;
        }
        .title {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.5px;
        }
        .big {
            font-size: 16px;
            font-weight: bold;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .muted { font-size: 10px; }
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
    </style>
</head>

<body>

@php
    /**
     * Extract only value after first colon
     */
    function val($line) {
        return trim(preg_replace('/^[^:]*:\s*/', '', $line));
    }

    /**
     * Display helper – always show NA if empty/null
     */
    function show($value) {
        $value = trim((string) $value);
        return $value !== '' ? $value : 'NA';
    }

    // Initialize defaults
    $data = [
        'address'     => '',
        'landmark'    => '',
        'post_office' => '',
        'village'     => '',
        'taluka'      => '',
        'district'    => '',
        'state'       => '',
        'pincode'     => '',
        'country'     => 'India',
    ];

    $lines = preg_split('/\r\n|\r|\n/', $slip->address ?? '');

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;

        // Ignore noise
        if (preg_match('/^(label|name|phone)/i', $line)) continue;

        if (preg_match('/^address(\s+line\s*1)?\s*:/i', $line)) {
            $data['address'] = val($line);
        }
        elseif (preg_match('/^landmark\s*:/i', $line)) {
            $data['landmark'] = val($line);
        }
        elseif (preg_match('/^post office\s*:/i', $line)) {
            $data['post_office'] = val($line);
        }
        elseif (preg_match('/^village\s*:/i', $line)) {
            $data['village'] = val($line);
        }
        elseif (preg_match('/^taluka\s*:/i', $line)) {
            $data['taluka'] = val($line);
        }
        elseif (preg_match('/^district\s*:/i', $line)) {
            $data['district'] = val($line);
        }
        elseif (preg_match('/^state\s*/i', $line)) {
            preg_match('/\b\d{6}\b/', $line, $m);
            $data['pincode'] = $m[0] ?? '';

            $state = val($line);
            $state = preg_replace('/\b\d{6}\b/', '', $state);
            $data['state'] = trim($state, ' -');
        }
        elseif (preg_match('/^country\s*:/i', $line)) {
            $data['country'] = val($line);
        }
    }

    // Fallback pincode anywhere
    if ($data['pincode'] === '') {
        preg_match('/\b\d{6}\b/', $slip->address ?? '', $m);
        $data['pincode'] = $m[0] ?? '';
    }
@endphp

<div class="label">

    <!-- Header -->
    <div class="row">
        <div class="col big">
            Pincode: {{ show($data['pincode']) }}
        </div>
        <div class="col right big">
            COD Amount: Rs.{{ number_format($slip->cod_amount) }}
        </div>
    </div>

    <div class="center title" style="margin-top:4px;">
        BUSINESS PARCEL<br>
        CASH ON DELIVERY
    </div>

    <div class="center muted" style="margin-top:4px;">
        Payment Office : {{ $slip->payment_office ?? 'Rajkot H.O.' }}<br>
        Register No / E-Biller ID : {{ $slip->customer_id }}
    </div>

    <div class="divider"></div>

    <!-- TO -->
    <div class="box">
        <strong>To,</strong><br>
        <strong>Name:</strong> {{ show($slip->customer_name) }}<br>

        <strong>Address:</strong> {{ show($data['address']) }}<br>
        <strong>Landmark:</strong> {{ show($data['landmark']) }}<br>
        <strong>Post Office:</strong> {{ show($data['post_office']) }}<br>
        <strong>Village:</strong> {{ show($data['village']) }}<br>
        <strong>Taluka:</strong> {{ show($data['taluka']) }}<br>
        <strong>District:</strong> {{ show($data['district']) }}<br>
        <strong>State:</strong> {{ show($data['state']) }}<br>
        <strong>Pincode:</strong> {{ show($data['pincode']) }}<br>
        <strong>Country:</strong> {{ show($data['country']) }}<br>

        <strong>Contact Number:</strong> {{ show($slip->mobile) }}<br>
        <strong>Relative Phone:</strong> {{ show($slip->alt_mobile) }}<br>
    </div>

    <!-- FROM -->
    <div class="box">
        <strong>From,</strong><br>
        <strong>Krushify Agro Pvt. Ltd.</strong><br>
        Srp Camp, New 150ft Ring Road,<br>
        Ghanteshwar, Bapa Sitaram Chowk,<br>
        Vardhman Sheri Block No: 22<br>
        Gujarat<br>
        Email: info@krushifyagro.com<br>
        Mobile: 9199125925<br>
        GST: 24AAMCK0386L1Z6
    </div>

    <div class="divider"></div>

    <!-- FOOTER -->
    <div class="muted center">
        If article undelivered, please arrange return to Rajkot H.O.<br>
        “I hereby certify that this article does not contain any dangerous or prohibited goods according to Indian Post rules.”
    </div>

</div>

</body>
</html>
