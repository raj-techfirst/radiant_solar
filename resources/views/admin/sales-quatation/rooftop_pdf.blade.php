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
            'email' => 'info@radiantsolarsolution.com',
            'website' => 'www.radiantsolarsolution.com',
            'address' =>
                'Office No. 1709, Wings Business Bay, Nr. ITC Fortune Hotel,<br>150 Feet Ring Road, Rajkot, Gujarat 360004',
            'gstin' => '24ABBFR7294M1ZN',
        ];
        $validDays = 7;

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
        $logoPath = public_path('img/logo.png');
        $logoSrc = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        /* ------------------------------------------------------------------
     | Figures
     * ------------------------------------------------------------------ */
        $ref = env('APP_SORT') . '/EPC/' . str_pad($sales_data->id, 2, '0', STR_PAD_LEFT);
        $date = date('d-m-Y', strtotime($sales_data->created_at));
        $kw = $sales_data->pv_capacity_kw;
        $ratePerKw = $sales_data->total_system_cost > 0 && $kw > 0 ? $sales_data->total_system_cost / $kw : 0;
        $totalSubsidy = (float) $sales_data->subsidy + (float) $sales_data->state_subsidy;
        $netPrice = (float) $sales_data->total_amount - $totalSubsidy;
        $panelMake = collect($sales_data->company)->pluck('name')->filter()->implode(' / ');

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

        $ic['heroPanel'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">' .
                '<circle cx="321" cy="48" r="37" fill="#F07C00"/><circle cx="321" cy="48" r="22" fill="#FFB25E"/>' .
                '<polygon points="80,100 397,100 328,295 10,295" fill="#2E3A48"/>' .
                '<g stroke="#8C97A4" stroke-width="1.2">' .
                '<line x1="143.4" y1="100" x2="73.6" y2="295"/><line x1="206.8" y1="100" x2="137.2" y2="295"/>' .
                '<line x1="270.2" y1="100" x2="200.8" y2="295"/><line x1="333.6" y1="100" x2="264.4" y2="295"/>' .
                '<line x1="62.5" y1="148.75" x2="379.75" y2="148.75"/><line x1="45" y1="197.5" x2="362.5" y2="197.5"/>' .
                '<line x1="27.5" y1="246.25" x2="345.25" y2="246.25"/></g>' .
                '<polyline points="80,100 10,295 328,295" fill="none" stroke="#F07C00" stroke-width="2.5"/></svg>',
        );

        $ic['heroStrip'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="924" height="90" viewBox="0 0 924 90" preserveAspectRatio="none">' .
                '<polygon points="0,0 924,0 0,70" fill="#1F2832"/><polygon points="0,70 924,0 924,24 0,90" fill="#F07C00"/></svg>',
        );

        $ic['panel'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80">' .
                '<g stroke="#F07C00" stroke-width="1.4"><line x1="12" y1="2" x2="12" y2="4.5"/><line x1="12" y1="19.5" x2="12" y2="22"/>' .
                '<line x1="2" y1="12" x2="4.5" y2="12"/><line x1="19.5" y1="12" x2="22" y2="12"/>' .
                '<line x1="5" y1="5" x2="6.8" y2="6.8"/><line x1="19" y1="5" x2="17.2" y2="6.8"/>' .
                '<line x1="5" y1="19" x2="6.8" y2="17.2"/><line x1="19" y1="19" x2="17.2" y2="17.2"/></g>' .
                '<circle cx="12" cy="12" r="5.5" fill="#F07C00"/>' .
                '<g stroke="#F7A85A" stroke-width="0.9" stroke-dasharray="1.5,1.8"><line x1="18" y1="17" x2="30" y2="34"/><line x1="21" y1="15" x2="36" y2="34"/><line x1="23" y1="12" x2="42" y2="34"/></g>' .
                '<polygon points="28,36 78,36 66,68 14,68" fill="#1F2832"/>' .
                '<g stroke="#8C97A4" stroke-width="0.9"><line x1="40.5" y1="36" x2="27" y2="68"/><line x1="53" y1="36" x2="40" y2="68"/><line x1="65.5" y1="36" x2="53" y2="68"/>' .
                '<line x1="23.33" y1="46.67" x2="74" y2="46.67"/><line x1="18.67" y1="57.33" x2="70" y2="57.33"/></g>' .
                '<line x1="12" y1="69.5" x2="68" y2="69.5" stroke="#F07C00" stroke-width="2.5"/>' .
                '<g stroke="#1F2832" stroke-width="2"><line x1="22" y1="71" x2="18" y2="77"/><line x1="58" y1="71" x2="62" y2="77"/></g></svg>',
        );

        $box =
            '<rect x="0" y="0" width="42" height="42" rx="7" ry="7" fill="#1F2832"/><rect x="3" y="3" width="36" height="36" rx="5" ry="5" fill="none" stroke="#3D4A59" stroke-width="1"/><circle cx="36" cy="7" r="2.5" fill="#F07C00"/>';
        $ic['dc'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">' .
                $box .
                '<text x="11.6" y="25.6" font-family="DejaVu Sans" font-weight="bold" font-size="13" fill="#FFFFFF">DC</text></svg>',
        );
        $ic['ac'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">' .
                $box .
                '<text x="11.6" y="25.6" font-family="DejaVu Sans" font-weight="bold" font-size="13" fill="#FFFFFF">AC</text></svg>',
        );
        $ic['inverter'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">' .
                $box .
                '<line x1="11" y1="32" x2="31" y2="11" stroke="#F07C00" stroke-width="2"/>' .
                '<text x="7" y="16" font-family="DejaVu Sans" font-weight="bold" font-size="8" fill="#FFFFFF">DC</text>' .
                '<text x="23" y="35" font-family="DejaVu Sans" font-weight="bold" font-size="8" fill="#FFFFFF">AC</text></svg>',
        );
        $ic['genMeter'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">' .
                '<circle cx="21" cy="21" r="19" fill="#FFFFFF" stroke="#1F2832" stroke-width="3"/>' .
                '<path d="M 9 24 A 12 12 0 0 1 21 12" fill="none" stroke="#F07C00" stroke-width="4"/>' .
                '<path d="M 21 12 A 12 12 0 0 1 33 24" fill="none" stroke="#C9CED4" stroke-width="4"/>' .
                '<line x1="21" y1="24" x2="29" y2="13" stroke="#1F2832" stroke-width="2.5"/><circle cx="21" cy="24" r="2.5" fill="#1F2832"/>' .
                '<text x="15.1" y="34" font-family="DejaVu Sans" font-weight="bold" font-size="5.5" fill="#6B7280">kWh</text></svg>',
        );
        $ic['house'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="56" height="50" viewBox="0 0 56 50">' .
                '<rect x="44" y="3" width="6" height="13" fill="#1F2832"/>' .
                '<polygon points="1,22 28,2 55,22" fill="#F07C00"/>' .
                '<rect x="9" y="22" width="38" height="26" fill="#FFFFFF" stroke="#1F2832" stroke-width="3"/>' .
                '<rect x="15" y="28" width="9" height="9" fill="#FDE8CC" stroke="#1F2832" stroke-width="1.5"/>' .
                '<rect x="31" y="30" width="9" height="18" fill="#1F2832"/></svg>',
        );
        $ic['netMeter'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">' .
                '<circle cx="21" cy="21" r="19" fill="#FFFFFF" stroke="#1F2832" stroke-width="3"/>' .
                '<line x1="12" y1="16" x2="28" y2="16" stroke="#F07C00" stroke-width="2"/><polygon points="27,12 32,16 27,20" fill="#F07C00"/>' .
                '<line x1="14" y1="26" x2="30" y2="26" stroke="#1F2832" stroke-width="2"/><polygon points="15,22 10,26 15,30" fill="#1F2832"/></svg>',
        );
        $ic['transformer'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="46" viewBox="0 0 40 46">' .
                '<rect x="11" y="0" width="4" height="10" fill="#F07C00"/><rect x="25" y="0" width="4" height="10" fill="#F07C00"/>' .
                '<rect x="4" y="9" width="32" height="30" rx="3" ry="3" fill="#1F2832"/>' .
                '<g stroke="#4A5664" stroke-width="1.3"><line x1="11" y1="14" x2="11" y2="34"/><line x1="15.5" y1="14" x2="15.5" y2="34"/><line x1="20" y1="14" x2="20" y2="34"/><line x1="24.5" y1="14" x2="24.5" y2="34"/><line x1="29" y1="14" x2="29" y2="34"/></g>' .
                '<rect x="2" y="39" width="36" height="5" fill="#F07C00"/></svg>',
        );
        $ic['tower'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="52" viewBox="0 0 40 52">' .
                '<g stroke="#F07C00" stroke-width="1.6"><line x1="14" y1="16" x2="27" y2="34"/><line x1="26" y1="16" x2="13" y2="34"/><line x1="12" y1="34" x2="29" y2="50"/><line x1="28" y1="34" x2="11" y2="50"/></g>' .
                '<g stroke="#1F2832" stroke-width="2.2"><line x1="17" y1="1" x2="7" y2="51"/><line x1="23" y1="1" x2="33" y2="51"/>' .
                '<line x1="5" y1="7" x2="35" y2="7"/><line x1="9" y1="15" x2="31" y2="15"/><line x1="17" y1="1" x2="23" y2="1"/></g></svg>',
        );
        $ic['arrow'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="29" height="8" viewBox="0 0 29 8"><line x1="0" y1="4" x2="23" y2="4" stroke="#F07C00" stroke-width="1.3"/><polygon points="22,0.5 29,4 22,7.5" fill="#F07C00"/></svg>',
        );
        $ic['arrow2'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="29" height="8" viewBox="0 0 29 8"><polygon points="0,4 7,0.5 7,7.5" fill="#F07C00"/><line x1="6" y1="4" x2="23" y2="4" stroke="#F07C00" stroke-width="1.3"/><polygon points="22,0.5 29,4 22,7.5" fill="#F07C00"/></svg>',
        );
        $ic['arrowDown'] = $svg(
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="24" viewBox="0 0 10 24"><line x1="5" y1="0" x2="5" y2="18" stroke="#F07C00" stroke-width="1.3"/><polygon points="1,17 9,17 5,24" fill="#F07C00"/></svg>',
        );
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
            background: #1F2832;
            height: 225pt;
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
        <table style="width: 100%;">
            <tr>
                <td style="padding: 55pt 0 0 30pt;">
                    <div class="hero-label">ROOFTOP SOLAR PROPOSAL</div>
                    <div class="hero-title">Your home,<br>powered by<br><span class="orange">the sun.</span></div>
                    <div class="hero-sub">Grid-tied {{ $kw }} kW residential system &nbsp;•&nbsp; Turnkey with
                        subsidy</div>
                </td>
                <td style="width: 258pt; padding: 6pt 10pt 0 0;">
                    <img src="{{ $ic['heroPanel'] }}" style="width: 258pt; height: 193pt;">
                </td>
            </tr>
        </table>
    </div>
    <img src="{{ $ic['heroStrip'] }}" style="width: 595.28pt; height: 58pt; margin-top: -1pt;">

    <div class="wrap">
        <div class="prep" style="margin-top: 42pt;">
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
            <div class="b" style="font-size: 11.5pt; margin-top: 3pt;">{{ $sales_data->agent_name }}</div>
            <div class="muted" style="font-size: 7pt; margin-top: 2pt;">Authorised Person &nbsp;•&nbsp;
                {{ $company['name'] }} &nbsp;•&nbsp; {{ $sales_data->agent_mobile }}</div>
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

        <div class="flow" style="margin-top: 18pt;">
            <table>
                {{-- Row 1: generation side --}}
                <tr>
                    <td style="width: 84pt; height: 80pt; vertical-align: bottom;"><img src="{{ $ic['panel'] }}"
                            style="width: 80pt; height: 80pt; margin: 0 auto;"></td>
                    <td style="width: 31pt; vertical-align: bottom; padding-bottom: 17pt;"><img
                            src="{{ $ic['arrow'] }}" style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="width: 70pt; vertical-align: bottom;"><img src="{{ $ic['dc'] }}"
                            style="width: 42pt; height: 42pt; margin: 0 auto;"></td>
                    <td style="width: 31pt; vertical-align: bottom; padding-bottom: 17pt;"><img
                            src="{{ $ic['arrow'] }}" style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="width: 70pt; vertical-align: bottom;"><img src="{{ $ic['inverter'] }}"
                            style="width: 42pt; height: 42pt; margin: 0 auto;"></td>
                    <td style="width: 31pt; vertical-align: bottom; padding-bottom: 17pt;"><img
                            src="{{ $ic['arrow'] }}" style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="width: 70pt; vertical-align: bottom;"><img src="{{ $ic['ac'] }}"
                            style="width: 42pt; height: 42pt; margin: 0 auto;"></td>
                    <td style="width: 31pt; vertical-align: bottom; padding-bottom: 17pt;"><img
                            src="{{ $ic['arrow'] }}" style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="width: 90pt; vertical-align: bottom;"><img src="{{ $ic['genMeter'] }}"
                            style="width: 42pt; height: 42pt; margin: 0 auto;"></td>
                </tr>
                <tr>
                    <td>
                        <div class="t">Solar panels</div>
                        <div class="s">Sunlight to DC power</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">DC box</div>
                        <div class="s">DC protection</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">Inverter</div>
                        <div class="s">DC to AC</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">AC box</div>
                        <div class="s">AC protection</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">Generation meter</div>
                        <div class="s">Counts solar units</div>
                    </td>
                </tr>
                <tr>
                    <td colspan="8"></td>
                    <td style="padding-top: 3pt;"><img src="{{ $ic['arrowDown'] }}"
                            style="width: 8pt; height: 20pt; margin: 0 auto;"></td>
                </tr>
                {{-- Row 2: consumption / grid side --}}
                <tr>
                    <td colspan="2" style="vertical-align: middle; padding-right: 6pt;">
                        <div class="legend">
                            <table>
                                <tr>
                                    <td style="width: 11pt;">
                                        <div class="dot" style="background: #F07C00;"></div>
                                    </td>
                                    <td>Solar powers home first</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="dot" style="background: #1E9E6A;"></div>
                                    </td>
                                    <td>Surplus exported to grid</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="dot" style="background: #1F2832;"></div>
                                    </td>
                                    <td>Grid supplies at night</td>
                                </tr>
                            </table>
                        </div>
                    </td>
                    <td style="vertical-align: bottom; height: 50pt;"><img src="{{ $ic['tower'] }}"
                            style="width: 40pt; height: 52pt; margin: 0 auto;"></td>
                    <td style="vertical-align: middle;"><img src="{{ $ic['arrow2'] }}"
                            style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="vertical-align: bottom;"><img src="{{ $ic['transformer'] }}"
                            style="width: 40pt; height: 46pt; margin: 0 auto;"></td>
                    <td style="vertical-align: middle;"><img src="{{ $ic['arrow2'] }}"
                            style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="vertical-align: bottom;"><img src="{{ $ic['netMeter'] }}"
                            style="width: 42pt; height: 42pt; margin: 0 auto 2pt auto;"></td>
                    <td style="vertical-align: middle;"><img src="{{ $ic['arrow2'] }}"
                            style="width: 29pt; height: 8pt; margin: 0 auto;"></td>
                    <td style="vertical-align: bottom;"><img src="{{ $ic['house'] }}"
                            style="width: 56pt; height: 50pt; margin: 0 auto;"></td>
                </tr>
                <tr>
                    <td colspan="2"></td>
                    <td>
                        <div class="t">Grid</div>
                        <div class="s">Supply &amp; export</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">Transformer</div>
                        <div class="s">DISCOM network</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">Net meter</div>
                        <div class="s">Import / export</div>
                    </td>
                    <td></td>
                    <td>
                        <div class="t">Home loads</div>
                        <div class="s">Used first</div>
                    </td>
                </tr>
            </table>
        </div>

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
        ['Long warranty', '30-yr panel, 10-yr inverter'],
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
                @foreach ([['Accept offer', 'Valid ' . $validDays . ' days'], ['10% advance', 'With purchase order'], ['90% payment', 'Before material dispatch'], ['Installation', 'Delivery ~90 days from PO'], ['Commissioning', 'Plant handed over']] as [$t, $s])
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

        <table style="width: 100%; margin-top: 22pt;">
            <tr>
                @foreach ([['30 yrs', 'Module performance', '10 yrs against manufacturing defects. 90% output for first 10 yrs, 80% output for next 15 yrs.'], ['10 yrs', 'Inverter warranty', "As per inverter manufacturer's terms and conditions."], ['5 yrs', 'Other equipment', 'From the date of installation of the project.']] as $i => [$big, $t, $s])
                    @if ($i > 0)
                        <td style="width: 13.5pt;"></td>
                    @endif
                    <td style="width: 169pt;">
                        <div class="war">
                            <div class="big">{{ $big }}</div>
                            <div class="t">{{ $t }}</div>
                            <div class="s">{{ $s }}</div>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>

        <div class="h4" style="margin-top: 20pt;">Warranty exclusions</div>
        <table class="bullets" style="width: 100%; margin-top: 9pt;">
            @foreach (['Breakage of panels or any other equipment is not covered under warranty.', 'Products damaged, misused, abnormally handled, or not maintained as per the product manual.', 'Unauthorised tampering with electrical parts and connections.', 'Abnormal environmental conditions such as acid rain, earthquake, heavy wind, rains, etc.'] as $line)
                <tr>
                    <td class="bd">
                        <div></div>
                    </td>
                    <td>{{ $line }}</td>
                </tr>
            @endforeach
        </table>

        <div class="h4" style="margin-top: 13pt;">Payment terms</div>
        <table style="width: 100%; margin-top: 9pt;">
            <tr>
                <td style="width: 261pt;">
                    <div class="pay" style="background: #1F2832;">
                        <table>
                            <tr>
                                <td class="pct orange">10%</td>
                                <td class="txt">Advance with purchase order</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 13.5pt;"></td>
                <td>
                    <div class="pay" style="background: #F07C00;">
                        <table>
                            <tr>
                                <td class="pct" style="color: #FFFFFF;">90%</td>
                                <td class="txt">Before material dispatch</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div class="h4" style="margin-top: 17pt;">Delivery, insurance &amp; validity</div>
        <table class="bullets" style="width: 100%; margin-top: 9pt;">
            @foreach (['Delivery: normally 90 days from the date of PO, subject to all legal procedures and sanctions from concerned Govt. departments.', 'Insurance: after commissioning the plant is handed over to the client, who arranges suitable asset insurance for the PV system.', 'Validity: this offer remains open for acceptance for ' . $validDays . ' days from the date of the offer.'] as $line)
                <tr>
                    <td class="bd">
                        <div></div>
                    </td>
                    <td>{{ $line }}</td>
                </tr>
            @endforeach
        </table>

        <div class="po" style="margin-top: 17pt;">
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

        <table class="cta" style="width: 100%; margin-top: 19pt;">
            <tr>
                <td class="l">
                    <div style="font-size: 13pt; font-weight: bold;">Ready to go solar?</div>
                    <div style="font-size: 7.8pt; color: #C3C8CF; line-height: 9.4pt; margin-top: 6pt;">
                        Call {{ $sales_data->agent_name }} on {{ $sales_data->agent_mobile }}<br>or write to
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
