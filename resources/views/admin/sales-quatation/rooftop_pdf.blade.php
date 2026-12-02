<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @php
        /* ------------------------------------------------------------------
     | Static company details (not stored on the sale record)
     * ------------------------------------------------------------------ */
        $company = [
            'name' => env('APP_NAME'),
            'email' => trim((string) env('APP_OWNER_EMAIL', 'info@radiantsolarsolution.com')),
            'website' => 'www.radiantsolarsolution.com',
            'address' => trim((string) env('APP_OWNER_ADDRESS', 'Office No. 1709, Wings Business Bay, Nr. ITC Fortune Hotel,<br>150 Feet Ring Road, Rajkot, Gujarat 360004')),
            'gstin' => trim((string) env('APP_OWNER_GST', '24ABBFR7294M1ZN')),
        ];
        $termsPolicyData = \App\Models\Policy::resolvedTermsData($policy_data ?? null, 'resident');
        $contactName = trim((string) ($sales_data->agent_name ?? '')) ?: trim((string) env('APP_OWNER_NAME', ''));
        $contactMobile = trim((string) ($sales_data->agent_mobile ?? '')) ?: trim((string) env('APP_OWNER_MOBILE', ''));
        $validDays = (int) ($termsPolicyData['validity_days'] ?? 7);

        /* ------------------------------------------------------------------
     | Helpers
     * ------------------------------------------------------------------ */
        // Indian currency format: 108000 => ₹1,08,000 (decimals only when needed)
        $inr = function ($amount, $decimals = null) {
            $amount = (float) $amount;
            $neg = $amount < 0;
            $amount = abs($amount);
            if ($decimals === null) {
                $decimals = round($amount, 2) == floor($amount) ? 0 : 2;
            }
            $parts = explode('.', number_format($amount, $decimals, '.', ''));
            $int = $parts[0];
            if (strlen($int) > 3) {
                $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
                $int = $rest . ',' . substr($int, -3);
            }
            return ($neg ? '-' : '') . '₹' . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
        };
        $svg = fn($markup) => 'data:image/svg+xml;base64,' . base64_encode($markup);
        $proposalImg = function ($file) {
            $path = public_path('img/proposal/' . $file);
            return is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
        };
        $logoSrc = $proposalImg('logo.png');

        /* ------------------------------------------------------------------
     | Figures
     * ------------------------------------------------------------------ */
        $ref = env('APP_SORT') . '/EPC/' . str_pad($sales_data->id, 2, '0', STR_PAD_LEFT);
        $date = date('d-m-Y', strtotime($sales_data->created_at));
        $kw = $sales_data->pv_capacity_kw;
        $ratePerKw = $sales_data->total_system_cost > 0 && $kw > 0 ? $sales_data->total_system_cost / $kw : 0;
        $totalSubsidy = (float) $sales_data->subsidy + (float) $sales_data->state_subsidy;
        $netPrice = (float) $sales_data->total_amount - $totalSubsidy;
        $panelMake = collect($sales_data->company ?? [])->pluck('name')->filter()->implode(' / ');
        $panelWarranty = formatCompanyWarranty($sales_data->company ?? [], '30');
        $panelWarrantyShort = formatCompanyWarranty($sales_data->company ?? [], '30', true);
        $inverterWarranty = formatCompanyWarranty($sales_data->inverter_company ?? [], '10');
        $inverterWarrantyShort = formatCompanyWarranty($sales_data->inverter_company ?? [], '10', true);

        /* Commercial offer rows */
        $priceRows = [
            ['label' => 'Total project cost (payable)', 'value' => $inr($sales_data->total_amount), 'green' => false],
            [
                'label' => 'Meter charges (approx.)',
                'value' => $sales_data->meter_charges_extra == 'Yes' ? 'Extra' : $inr($sales_data->meter_charges),
                'green' => false,
            ],
            ['label' => 'Registration charges', 'value' => $inr($sales_data->registration_fee), 'green' => false],
        ];
        if ($sales_data->other_charge_amount != null && $sales_data->other_charge_amount != 0) {
            $priceRows[] = [
                'label' => $sales_data->other_charge_name,
                'value' => $inr($sales_data->other_charge_amount),
                'green' => false,
            ];
        }
        $priceRows[] = [
            'label' => 'Less: Central Govt. subsidy',
            'value' => '– ' . $inr($sales_data->subsidy),
            'green' => true,
        ];
        $priceRows[] = [
            'label' => 'Less: State Govt. subsidy',
            'value' => '– ' . $inr($sales_data->state_subsidy),
            'green' => true,
        ];

        /* BOM rows ('item' is HTML) */
        $bomRows = [
            [
                'item' => 'Solar modules (' . e($sales_data->penal_type_name) . ')',
                'qty' => $sales_data->penal_nos . ' Nos',
                'size' => $sales_data->panel_watt . ' Wp',
                'make' => $panelMake,
                'bold' => true,
            ],
            [
                'item' => 'String-type grid-tied inverter',
                'qty' => $sales_data->no_of_inveter . ' Nos',
                'size' => $sales_data->inveter_capacity . ' kW',
                'make' => $sales_data->inveter_company_id,
                'bold' => true,
            ],
        ];
        $bomNote =
            'If any material mentioned above is unavailable, it will be replaced with a comparable reputed brand to complete the project, without prior notice.';
        if ($technicalSpecification->count() > 0) {
            foreach ($technicalSpecification as $techValue) {
                if ($techValue['type'] === 'note') {
                    $bomNote = $techValue['itemDescription'];
                    continue;
                }
                $bomRows[] = [
                    'item' => $techValue['itemDescription'],
                    'qty' => $techValue['qty'],
                    'size' => $techValue['size'],
                    'make' => $techValue['make'],
                    'bold' => false,
                ];
            }
        } else {
            $bomRows[] = [
                'item' => 'Module mounting structure – HDG iron, 80-micron zinc, SS 304 bolts',
                'qty' => '1 Set',
                'size' => $sales_data->structure,
                'make' => 'Reputed make',
                'bold' => false,
            ];
            foreach (
                [
                    ['AC distribution box', 'Nos', 'L&T / Schneider eq.'],
                    ['DC distribution box', 'Nos', 'L&T / Schneider eq.'],
                    ['AC cables', 'Mtr', 'Havells / Polycab eq.'],
                    ['DC cables', 'Mtr', 'Havells / Polycab eq.'],
                    ['LA cables', 'Mtr', 'Johnson / Kanbary eq.'],
                    ['Earthing kit', 'Nos', 'Reputed make'],
                    ['Lightning arrester system', 'Nos', 'Reputed make'],
                    ['BOS', 'Nos', 'Reputed make'],
                ]
                as [$item, $qty, $make]
            ) {
                $bomRows[] = [
                    'item' => e($item),
                    'qty' => $qty,
                    'size' => 'As per design',
                    'make' => $make,
                    'bold' => false,
                ];
            }
        }

        /* ------------------------------------------------------------------
     | SVG artwork
     * ------------------------------------------------------------------ */
        $ic = [];

        $ic['check'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 15 15"><circle cx="7.5" cy="7.5" r="7.5" fill="#F07C00"/><polyline points="4.3,7.8 6.6,10.1 10.8,5.2" fill="none" stroke="#FFFFFF" stroke-width="1.5"/></svg>',
        );

        $journey =
            '<svg xmlns="http://www.w3.org/2000/svg" width="535" height="30" viewBox="0 0 535 30"><line x1="53.5" y1="15" x2="481.5" y2="15" stroke="#E3E5E8" stroke-width="2"/>';
        foreach ([1, 2, 3, 4, 5] as $n) {
            $cx = 53.5 + ($n - 1) * 107;
            $journey .=
                '<circle cx="' .
                $cx .
                '" cy="15" r="13.5" fill="#FFFFFF" stroke="#F07C00" stroke-width="2"/>' .
                '<text x="' .
                ($cx - 2.9) .
                '" y="18.6" font-family="DejaVu Sans" font-weight="bold" font-size="10" fill="#F07C00">' .
                $n .
                '</text>';
        }
        $ic['journey'] = $svg($journey . '</svg>');
    @endphp
    <style>
        @page {
            margin: 0 0 38pt 0;
        }

        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            color: #1F2832;
            line-height: 1.05;
        }

        table {
            border-collapse: collapse;
            border-spacing: 0;
        }

        td,
        th {
            padding: 0;
            vertical-align: top;
        }

        img {
            display: block;
        }

        p {
            margin: 0;
        }

        .orange {
            color: #F07C00;
        }

        .green {
            color: #1E9E6A;
        }

        .muted {
            color: #6B7280;
        }

        .b {
            font-weight: bold;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .caps {
            text-transform: uppercase;
            letter-spacing: 1.2pt;
            font-weight: bold;
            font-size: 6pt;
        }

        .page-break {
            page-break-before: always;
        }

        .wrap {
            padding: 0 30pt;
        }

        /* Footer (every page) */
        #footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -38pt;
            height: 38pt;
        }

        #footer .bar {
            height: 3pt;
            background: #F07C00;
        }

        #footer table {
            width: 100%;
            background: #1F2832;
        }

        #footer td {
            color: #FFFFFF;
            font-size: 6.8pt;
            padding-top: 12pt;
            padding-bottom: 14pt;
        }

        .pagenum:before {
            content: counter(page) " / 4";
        }

        /* Header */
        .hdr {
            width: 100%;
        }

        .hdr td {
            vertical-align: top;
        }

        .hdr-title {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 1pt;
            color: #F07C00;
        }

        .hdr-meta {
            font-size: 6.5pt;
            color: #6B7280;
            margin-top: 2pt;
        }

        .hdr-bar {
            height: 3pt;
            background: #1F2832;
        }

        .hdr-bar div {
            width: 127pt;
            height: 3pt;
            background: #F07C00;
        }

        /* Section headings */
        .h1 {
            font-size: 21pt;
            font-weight: bold;
            line-height: 20pt;
            color: #1F2832;
        }

        .h1-line {
            width: 39pt;
            height: 3pt;
            background: #F07C00;
            margin-top: 9pt;
        }

        .lead {
            font-size: 9pt;
            line-height: 11pt;
            color: #6B7280;
            margin-top: 12pt;
        }

        .h3 {
            font-size: 13pt;
            font-weight: bold;
            color: #1F2832;
        }

        .h4 {
            font-size: 10.5pt;
            font-weight: bold;
            color: #1F2832;
        }

        /* Page 1 */
        .hero {
            position: relative;
            width: 595.28pt;
            height: 320.1pt;
            overflow: hidden;
        }

        .hero-label {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 1.6pt;
            color: #F07C00;
        }

        .hero-title {
            font-size: 34pt;
            line-height: 30.5pt;
            font-weight: bold;
            color: #FFFFFF;
            margin-top: 10pt;
        }

        .hero-sub {
            font-size: 8.5pt;
            color: #D3D7DD;
            margin-top: 18pt;
        }

        .prep {
            border: 1px solid #E3E5E8;
            border-left: 5pt solid #F07C00;
            padding: 12pt 15pt 12pt 17pt;
        }

        .prep-name {
            font-size: 15pt;
            font-weight: bold;
            margin-top: 3pt;
        }

        .prep-addr {
            font-size: 7.5pt;
            color: #6B7280;
            margin-top: 3pt;
        }

        .stat {
            height: 58pt;
            border-radius: 7pt;
            padding: 13pt 12pt;
        }

        .stat .lbl {
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
        }

        .stat .val {
            font-size: 15pt;
            font-weight: bold;
            margin-top: 7pt;
        }

        .stat .sub {
            font-size: 6.5pt;
            margin-top: 7pt;
        }

        .stat-dark {
            background: #1F2832;
            color: #FFFFFF;
        }

        .stat-dark .lbl,
        .stat-dark .sub {
            color: #D3D7DD;
        }

        .stat-light {
            background: #F3F4F6;
            color: #1F2832;
        }

        .stat-light .lbl,
        .stat-light .sub {
            color: #6B7280;
        }

        .stat-orange {
            background: #F07C00;
            color: #FFFFFF;
        }

        .letter p {
            font-size: 9.2pt;
            line-height: 12pt;
            margin-top: 8pt;
        }

        .sign {
            border-top: 1px solid #E3E5E8;
            padding-top: 12pt;
        }

        /* Page 2 */
        .flow {
            background: #F3F4F6;
            border-radius: 8pt;
            padding: 6pt 12pt 10pt 12pt;
            height: 204pt;
        }

        .flow td {
            text-align: center;
        }

        .flow .t {
            font-size: 7.5pt;
            font-weight: bold;
            white-space: nowrap;
            padding-top: 3pt;
        }

        .flow .s {
            font-size: 6.2pt;
            color: #6B7280;
            white-space: nowrap;
        }

        .legend {
            background: #FFFFFF;
            border: 1px solid #E3E5E8;
            border-radius: 6pt;
            padding: 6pt 8pt;
            text-align: left;
        }

        .legend td {
            text-align: left;
            font-size: 6.5pt;
            padding: 2.5pt 0;
            vertical-align: middle;
        }

        .dot {
            width: 6pt;
            height: 6pt;
            border-radius: 3pt;
        }

        .scope td {
            padding-bottom: 13pt;
            vertical-align: middle;
            font-size: 9pt;
        }

        .why {
            height: 72pt;
            border: 1px solid #E5E7EB;
            border-radius: 7pt;
            padding: 14pt 13pt;
        }

        .why .mark {
            width: 21pt;
            height: 3pt;
            background: #F07C00;
        }

        .why .t {
            font-size: 9pt;
            font-weight: bold;
            margin-top: 11pt;
        }

        .why .s {
            font-size: 6.5pt;
            color: #6B7280;
            line-height: 7.8pt;
            margin-top: 6pt;
        }

        .steps td {
            text-align: center;
            width: 20%;
            padding-top: 6pt;
        }

        .steps .t {
            font-size: 7.5pt;
            font-weight: bold;
        }

        .steps .s {
            font-size: 6.2pt;
            color: #6B7280;
            margin-top: 2pt;
        }

        /* Page 3 */
        .price {
            border: 1px solid #E3E5E8;
        }

        .price .rate {
            font-size: 7pt;
            color: #6B7280;
            padding: 10pt 15pt 4pt 15pt;
        }

        .price table {
            width: 100%;
        }

        .price td {
            padding: 0 15pt;
            height: 32pt;
            vertical-align: middle;
            font-size: 9.5pt;
        }

        .price tr.alt td {
            background: #F3F4F6;
        }

        .net td {
            vertical-align: middle;
        }

        .net .l {
            background: #1F2832;
            border-radius: 7pt 0 0 7pt;
            padding: 0 17pt;
            height: 56pt;
        }

        .net .r {
            background: #F07C00;
            width: 188pt;
            text-align: right;
            padding-right: 17pt;
            font-size: 21pt;
            font-weight: bold;
            color: #FFFFFF;
        }

        .bom {
            width: 100%;
        }

        .bom th {
            background: #1F2832;
            color: #FFFFFF;
            font-size: 7.5pt;
            text-align: left;
            padding: 7pt 8pt;
        }

        .bom td {
            font-size: 7.3pt;
            padding: 5.5pt 8pt;
            line-height: 7.4pt;
        }

        .bom tr.alt td {
            background: #F4F5F7;
        }

        .note {
            font-size: 6.8pt;
            color: #6B7280;
            line-height: 7.8pt;
            margin-top: 9pt;
        }

        /* Page 4 */
        .war {
            height: 87pt;
            background: #F3F4F6;
            border-top: 3pt solid #F07C00;
            border-radius: 7pt;
            padding: 16pt 12pt 10pt 12pt;
        }

        .war .big {
            font-size: 21pt;
            font-weight: bold;
            line-height: 17pt;
        }

        .war .t {
            font-size: 8pt;
            font-weight: bold;
            color: #F07C00;
            margin-top: 3pt;
        }

        .war .s {
            font-size: 6.5pt;
            color: #6B7280;
            line-height: 7.8pt;
            margin-top: 6pt;
        }

        .bullets td {
            font-size: 8pt;
            line-height: 9.4pt;
            padding-bottom: 5pt;
        }

        .bullets .bd {
            width: 11pt;
            padding-top: 4pt;
        }

        .bullets .bd div {
            width: 4.5pt;
            height: 4.5pt;
            border-radius: 2.25pt;
            background: #F07C00;
        }

        .pay {
            height: 43pt;
            border-radius: 7pt;
            padding: 0 15pt;
        }

        .pay td {
            vertical-align: middle;
            height: 43pt;
        }

        .pay .pct {
            font-size: 15pt;
            font-weight: bold;
            padding-right: 13pt;
        }

        .pay .txt {
            font-size: 8.5pt;
            color: #FFFFFF;
        }

        .po {
            border: 1px solid #E3E5E8;
            border-left: 5pt solid #F07C00;
            padding: 17pt 20pt 16pt 20pt;
        }

        .po .name {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 7pt;
        }

        .po .addr {
            font-size: 6.8pt;
            color: #6B7280;
            line-height: 8.6pt;
            margin-top: 5pt;
        }

        .po .gst {
            font-size: 7.8pt;
            font-weight: bold;
            margin-top: 8pt;
        }

        .bank td {
            font-size: 8pt;
            padding-bottom: 2.5pt;
        }

        .bank .k {
            color: #6B7280;
            width: 52pt;
        }

        .bank .v {
            font-weight: bold;
        }

        .cta td {
            vertical-align: middle;
        }

        .cta .l {
            background: #1F2832;
            border-radius: 7pt 0 0 7pt;
            padding: 0 18pt;
            height: 79pt;
            color: #FFFFFF;
        }

        .cta .r {
            background: #F07C00;
            width: 158pt;
            text-align: center;
            color: #FFFFFF;
        }
    </style>
</head>

<body>

    {{-- ================= FOOTER (repeats on every page) ================= --}}
    <div id="footer">
        <div class="bar"></div>
        <table>
            <tr>
                <td style="padding-left: 30pt;">{{ $company['email'] }} &nbsp; | &nbsp; {{ $company['website'] }}</td>
                <td class="right" style="padding-right: 30pt;"><span class="pagenum"
                        style="color: #F07C00; font-weight: bold;"></span></td>
            </tr>
        </table>
    </div>

    {{-- ======================================================================
     PAGE 1 — COVER
     ====================================================================== --}}
    <div class="wrap" style="height: 53pt; padding-top: 22pt;">
        <table class="hdr">
            <tr>
                <td>
                    <table>
                        <tr>
                            <td style="padding-right: 6pt;"><img src="{{ $logoSrc }}"
                                    style="width: 80pt; height: 24pt;"></td>
                        </tr>
                    </table>
                </td>
                <td class="right">
                    <div class="hdr-title">Ref: {{ $ref }}</div>
                    <div class="hdr-meta">Date: {{ $date }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="hero">
        <img src="{{ $proposalImg('hero.png') }}" style="position: absolute; left: 0; top: 0; width: 595.28pt; height: 320.1pt;">
        <div class="hero-label" style="position: absolute; left: 30pt; top: 55pt;">ROOFTOP SOLAR PROPOSAL</div>
        <div class="hero-title" style="position: absolute; left: 30pt; top: 75pt; margin-top: 0;">Your home,<br>powered by<br><span class="orange">the sun.</span></div>
        <div class="hero-sub" style="position: absolute; left: 30pt; top: 198pt; margin-top: 0;">Grid-tied {{ $kw }} kW residential system &nbsp;&bull;&nbsp; Turnkey with subsidy</div>
    </div>

    <div class="wrap">
        <div class="prep" style="margin-top: 6pt;">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <div class="caps muted">Prepared for</div>
                        <div class="prep-name">{{ $sales_data->name }}</div>
                        <div class="prep-addr">{{ $sales_data->address }} &nbsp;•&nbsp; {{ $sales_data->mobile }}
                        </div>
                    </td>
                    <td class="right" style="width: 120pt;">
                        <div class="caps muted">Valid for</div>
                        <div class="prep-name orange">{{ $validDays }} days</div>
                    </td>
                </tr>
            </table>
        </div>

        <table style="width: 100%; margin-top: 14pt;">
            <tr>
                <td style="width: 124pt;">
                    <div class="stat stat-dark">
                        <div class="lbl">SYSTEM SIZE</div>
                        <div class="val">{{ $kw }} kW</div>
                        <div class="sub">{{ $sales_data->penal_nos }} × {{ $sales_data->panel_watt }} Wp panels
                        </div>
                    </div>
                </td>
                <td style="width: 13.5pt;"></td>
                <td style="width: 124pt;">
                    <div class="stat stat-light">
                        <div class="lbl">PROJECT COST</div>
                        <div class="val">{{ $inr($sales_data->total_amount) }}</div>
                        <div class="sub">Turnkey, all inclusive</div>
                    </div>
                </td>
                <td style="width: 13.5pt;"></td>
                <td style="width: 124pt;">
                    <div class="stat stat-light">
                        <div class="lbl">TOTAL SUBSIDY</div>
                        <div class="val green">{{ $inr($totalSubsidy) }}</div>
                        <div class="sub">Central + State Govt.</div>
                    </div>
                </td>
                <td style="width: 13.5pt;"></td>
                <td style="width: 124pt;">
                    <div class="stat stat-orange">
                        <div class="lbl">YOU PAY</div>
                        <div class="val">{{ $inr($netPrice) }}</div>
                        <div class="sub">Net customer price</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="letter" style="margin-top: 32pt;">
            <div class="b" style="font-size: 10pt;">Respected Sir,</div>
            <p style="margin-top: 10pt;">Thank you for showing interest in our grid-connected solar system. We are
                pleased to submit our most competitive offer for a {{ $kw }} kW solar on-grid rooftop system
                as per your requirement.</p>
            <p>The price quoted is for a turnkey project, including design, supply, engineering, installation and
                commissioning at your premises. Please feel free to write or speak to us for any query or clarification.
            </p>
        </div>

        <div class="sign" style="margin-top: 42pt;">
            <div class="muted" style="font-size: 8pt;">Sunniest regards,</div>
            <div class="b" style="font-size: 11.5pt; margin-top: 3pt;">{{ $contactName }}</div>
            <div class="muted" style="font-size: 7pt; margin-top: 2pt;">Authorised Person &nbsp;•&nbsp;
                {{ $company['name'] }} &nbsp;•&nbsp; {{ $contactMobile }}</div>
        </div>
    </div>

    {{-- ======================================================================
     PAGE 2 — YOUR SOLAR SYSTEM
     ====================================================================== --}}
    <div class="page-break"></div>
    @php $pageTitle = 'YOUR SOLAR SYSTEM'; @endphp
    <div class="wrap" style="height: 44pt; padding-top: 22pt;">
        <table class="hdr">
            <tr>
                <td>
                    <table>
                        <tr>
                            <td style="padding-right: 6pt;"><img src="{{ $logoSrc }}"
                                    style="width: 80pt; height: 24pt;"></td>
                        </tr>
                    </table>
                </td>
                <td class="right">
                    <div class="hdr-title">{{ $pageTitle }}</div>
                    <div class="hdr-meta">Ref: {{ $ref }} &nbsp;•&nbsp; {{ $date }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="hdr-bar">
        <div></div>
    </div>

    <div class="wrap" style="padding-top: 20pt;">
        <div class="h1">How it works</div>
        <div class="h1-line"></div>
        <div class="lead">Sunlight to savings — the flow of your {{ $kw }} kW grid-tied system.</div>

        <img src="{{ $proposalImg('how-it-works.png') }}" style="width: 535pt; height: 218.8pt; margin-top: 18pt; display: block;">

        <div class="h3" style="margin-top: 22pt;">Scope of work</div>
        <table class="scope" style="width: 100%; margin-top: 9pt;">
            @foreach ([['Site survey, design & engineering', 'Supply of panels, inverter & all BOS'], ['Installation of module structure', 'Cabling, earthing & lightning arrester'], ['Testing & commissioning', 'Handover of the complete turnkey plant']] as [$a, $b])
                <tr>
                    <td style="width: 22pt;"><img src="{{ $ic['check'] }}" style="width: 15pt; height: 15pt;"></td>
                    <td style="width: 246pt;">{{ $a }}</td>
                    <td style="width: 22pt;"><img src="{{ $ic['check'] }}" style="width: 15pt; height: 15pt;"></td>
                    <td>{{ $b }}</td>
                </tr>
            @endforeach
        </table>

        <div class="h3" style="margin-top: 8pt;">Why Radiant</div>
        <table style="width: 100%; margin-top: 12pt;">
            <tr>
                @foreach ([
        ['Turnkey', 'One team, design to commissioning'],
        ['Subsidy adjusted', 'Net price already shown after subsidy'],
        [
            'Branded parts',
            collect([$panelMake, $sales_data->inveter_company_id, 'L&T / Schneider', 'Havells / Polycab'])->filter()->implode(', '),
        ],
        ['Long warranty', $panelWarrantyShort . ' panel, ' . $inverterWarrantyShort . ' inverter'],
    ] as $i => [$t, $s])
                    @if ($i > 0)
                        <td style="width: 13.5pt;"></td>
                    @endif
                    <td style="width: 124pt;">
                        <div class="why">
                            <div class="mark"></div>
                            <div class="t">{{ $t }}</div>
                            <div class="s">{{ $s }}</div>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>

        <div class="h3" style="margin-top: 22pt;">Your journey</div>
        <img src="{{ $ic['journey'] }}" style="width: 535pt; height: 30pt; margin-top: 12pt;">
        <table class="steps" style="width: 100%;">
            <tr>
                @foreach ([['Accept offer', 'Valid ' . $validDays . ' days'], [$termsPolicyData['payment_terms'][0]['percentage'] . ' advance', $termsPolicyData['payment_terms'][0]['label']], [$termsPolicyData['payment_terms'][1]['percentage'] . ' payment', $termsPolicyData['payment_terms'][1]['label']], ['Installation', 'Delivery ~90 days from PO'], ['Commissioning', 'Plant handed over']] as [$t, $s])
                    <td>
                        <div class="t">{{ $t }}</div>
                        <div class="s">{{ $s }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    </div>

    {{-- ======================================================================
     PAGE 3 — COMMERCIAL OFFER
     ====================================================================== --}}
    <div class="page-break"></div>
    @php $pageTitle = 'COMMERCIAL OFFER'; @endphp
    <div class="wrap" style="height: 44pt; padding-top: 22pt;">
        <table class="hdr">
            <tr>
                <td>
                    <table>
                        <tr>
                            <td style="padding-right: 6pt;"><img src="{{ $logoSrc }}"
                                    style="width: 80pt; height: 24pt;"></td>
                        </tr>
                    </table>
                </td>
                <td class="right">
                    <div class="hdr-title">{{ $pageTitle }}</div>
                    <div class="hdr-meta">Ref: {{ $ref }} &nbsp;•&nbsp; {{ $date }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="hdr-bar">
        <div></div>
    </div>

    <div class="wrap" style="padding-top: 20pt;">
        <div class="h1">Commercial Offer</div>
        <div class="h1-line"></div>
        <div class="lead">Complete EPC price for design, engineering, supply, installation and testing of a
            {{ $kw }} kW grid-tied solar power generating system.</div>

        <div class="price" style="margin-top: 20pt;">
            <div class="rate">Rate &nbsp;{{ $inr($ratePerKw, 2) }} / kW &nbsp;×&nbsp; {{ $kw }} kW</div>
            <table>
                @foreach ($priceRows as $row)
                    <tr class="{{ $loop->odd ? 'alt' : '' }}">
                        <td>{{ $row['label'] }}</td>
                        <td class="right b {{ $row['green'] ? 'green' : '' }}">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
            </table>
        </div>

        <table class="net" style="width: 100%; margin-top: 11pt;">
            <tr>
                <td class="l">
                    <div class="caps orange" style="font-size: 6.5pt;">Net customer price</div>
                    <div style="font-size: 7.5pt; color: #C3C8CF; margin-top: 4pt;">Total subsidy of
                        {{ $inr($totalSubsidy) }} already adjusted</div>
                </td>
                <td class="r">{{ $inr($netPrice) }}</td>
            </tr>
        </table>

        <div class="h3" style="margin-top: 26pt;">Technical Specifications &amp; BOM</div>
        <table class="bom" style="margin-top: 11pt;">
            <tr>
                <th style="width: 23pt;">#</th>
                <th>Item</th>
                <th style="width: 37pt;">Qty</th>
                <th style="width: 62pt;">Size</th>
                <th style="width: 125pt;">Make</th>
            </tr>
            @foreach ($bomRows as $row)
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="{{ $row['bold'] ? 'b' : '' }}">{!! $row['item'] !!}</td>
                    <td>{{ $row['qty'] }}</td>
                    <td>{{ $row['size'] }}</td>
                    <td class="{{ $row['bold'] ? 'b' : '' }}">{{ $row['make'] }}</td>
                </tr>
            @endforeach
        </table>
        <div class="note">Note: {!! $bomNote !!}</div>
    </div>

    {{-- ======================================================================
     PAGE 4 — TERMS & CONDITIONS
     ====================================================================== --}}
    <div class="page-break"></div>
    @php $pageTitle = 'TERMS & CONDITIONS'; @endphp
    <div class="wrap" style="height: 44pt; padding-top: 22pt;">
        <table class="hdr">
            <tr>
                <td>
                    <table>
                        <tr>
                            <td style="padding-right: 6pt;"><img src="{{ $logoSrc }}"
                                    style="width: 80pt; height: 24pt;"></td>
                        </tr>
                    </table>
                </td>
                <td class="right">
                    <div class="hdr-title">{{ $pageTitle }}</div>
                    <div class="hdr-meta">Ref: {{ $ref }} &nbsp;•&nbsp; {{ $date }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="hdr-bar">
        <div></div>
    </div>

    <div class="wrap" style="padding-top: 20pt;">
        <div class="h1">Warranty &amp; Terms</div>
        <div class="h1-line"></div>

        @php
            $warrantyCards = buildProposalWarrantyCards(
                $sales_data,
                '30',
                'Module performance',
                '10 yrs against manufacturing defects. 90% output for first 10 yrs, 80% output for next 15 yrs.',
                'Inverter warranty',
                "As per inverter manufacturer's terms and conditions.",
                $termsPolicyData['warranty_cards']
            );
            $cardCount = count($warrantyCards);
            $perRow = $cardCount <= 4 ? $cardCount : (int) ceil($cardCount / 2);
            $cardRows = array_chunk($warrantyCards, max(1, $perRow));
            $isMultiRow = count($cardRows) > 1;
            $gapPt = $perRow <= 3 ? 13.5 : 10;
            $cardWidthPt = round((535 - ($perRow - 1) * $gapPt) / $perRow, 2);
            $warStyle = $isMultiRow ? 'height: 54pt; padding: 8pt 9pt 6pt 9pt;' : '';
            $bigStyle = $isMultiRow ? 'font-size: 14.5pt; line-height: 13pt;' : ($perRow === 4 ? 'font-size: 17pt; line-height: 15pt;' : '');
            $descStyle = $isMultiRow ? 'margin-top: 2pt; font-size: 6pt; line-height: 6.8pt;' : '';
        @endphp
        @foreach ($cardRows as $rowIdx => $rowCards)
        <table style="width: 100%; margin-top: {{ $rowIdx === 0 ? ($isMultiRow ? 10 : 22) : 6 }}pt;">
            <tr>
                @foreach ($rowCards as $i => $card)
                    @if ($i > 0)
                        <td style="width: {{ $gapPt }}pt;"></td>
                    @endif
                    <td style="width: {{ $cardWidthPt }}pt;">
                        <div class="war" style="{{ $warStyle }}">
                            <div class="big" style="{{ $bigStyle }}">{{ $card['big'] }}</div>
                            <div class="t">{{ $card['title'] }}</div>
                            <div class="s" style="{{ $descStyle }}">{!! $card['desc'] !!}</div>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>
        @endforeach

        <div class="h4" style="margin-top: {{ $isMultiRow ? 11 : 20 }}pt;">Warranty exclusions</div>
        <table class="bullets" style="width: 100%; margin-top: 9pt;">
            @foreach ($termsPolicyData['warranty_exclusions'] as $line)
                <tr>
                    <td class="bd">
                        <div></div>
                    </td>
                    <td>{{ $line }}</td>
                </tr>
            @endforeach
        </table>

        <div class="h4" style="margin-top: {{ $isMultiRow ? 8 : 13 }}pt;">Payment terms</div>
        <table style="width: 100%; margin-top: 9pt;">
            <tr>
                <td style="width: 261pt;">
                    <div class="pay" style="background: #1F2832;">
                        <table>
                            <tr>
                                <td class="pct orange">{{ $termsPolicyData['payment_terms'][0]['percentage'] }}</td>
                                <td class="txt">{{ $termsPolicyData['payment_terms'][0]['label'] }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 13.5pt;"></td>
                <td>
                    <div class="pay" style="background: #F07C00;">
                        <table>
                            <tr>
                                <td class="pct" style="color: #FFFFFF;">{{ $termsPolicyData['payment_terms'][1]['percentage'] }}</td>
                                <td class="txt">{{ $termsPolicyData['payment_terms'][1]['label'] }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div class="h4" style="margin-top: {{ $isMultiRow ? 10 : 17 }}pt;">Delivery, insurance &amp; validity</div>
        <table class="bullets" style="width: 100%; margin-top: 9pt;">
            @foreach ($termsPolicyData['delivery_terms'] as $line)
                <tr>
                    <td class="bd">
                        <div></div>
                    </td>
                    <td>{{ $line }}</td>
                </tr>
            @endforeach
        </table>

        <div class="po" style="margin-top: {{ $isMultiRow ? 10 : 17 }}pt;">
            <table style="width: 100%;">
                <tr>
                    <td style="width: 55%; padding-right: 12pt;">
                        <div class="caps muted">Purchase order in favour of</div>
                        <div class="name">{{ $sales_data->holder_name ?: $company['name'] }}</div>
                        <div class="addr">{!! $company['address'] !!}</div>
                        <div class="gst">GSTIN: {{ $company['gstin'] }}</div>
                    </td>
                    <td>
                        <div class="caps muted">Bank details</div>
                        <table class="bank" style="margin-top: 7pt;">
                            <tr>
                                <td class="k">Bank</td>
                                <td class="v">{{ $sales_data->bank_name }}</td>
                            </tr>
                            <tr>
                                <td class="k">A/c No.</td>
                                <td class="v">{{ $sales_data->account_number }}</td>
                            </tr>
                            <tr>
                                <td class="k">IFSC</td>
                                <td class="v">{{ $sales_data->ifsc_number }}</td>
                            </tr>
                            <tr>
                                <td class="k">Branch</td>
                                <td class="v">{{ $sales_data->branch }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <table class="cta" style="width: 100%; margin-top: {{ $isMultiRow ? 11 : 19 }}pt;">
            <tr>
                <td class="l">
                    <div style="font-size: 13pt; font-weight: bold;">Ready to go solar?</div>
                    <div style="font-size: 7.8pt; color: #C3C8CF; line-height: 9.4pt; margin-top: 6pt;">
                        Call {{ $contactName }} on {{ $contactMobile }}<br>or write to
                        {{ $company['email'] }}
                    </div>
                </td>
                <td class="r">
                    <div class="caps" style="font-size: 6.5pt; color: #FFFFFF;">Offer valid</div>
                    <div style="font-size: 17pt; font-weight: bold; margin-top: 2pt;">{{ $validDays }} days</div>
                </td>
            </tr>
        </table>
    </div>

</body>

</html>
