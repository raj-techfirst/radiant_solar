@php
    /* ---------- Company details (edit here) ---------- */
    $companyName    = env('APP_NAME', 'Radiant Solar Solutions');
    $companyShort   = env('APP_SORT', 'RSS');
    $companyEmail   = 'info@radiantsolarsolution.com';
    $companyWebsite = 'www.radiantsolarsolution.com';
    $companyAddress = 'Office No. 1709, Wings Business Bay, Nr. ITC Fortune Hotel,<br>150 Feet Ring Road, Rajkot, Gujarat 360004';
    $companyGstin   = '24ABBFR7294M1ZN';

    // false = designed terms exactly as in the PDF, true = print $policy_data->policy instead
    $useDbPolicy = false;

    /* ---------- Helpers ---------- */
    // Indian digit grouping: 461557 => 4,61,557
    $inr = function ($amount, $decimals = 0) {
        $amount = (float) $amount;
        $parts  = explode('.', number_format(abs($amount), $decimals, '.', ''));
        $int    = $parts[0];
        if (strlen($int) > 3) {
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3)) . ',' . substr($int, -3);
        }
        return ($amount < 0 ? '-' : '') . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
    };

    $img = function ($file) {
        return 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('img/proposal/' . $file)));
    };

    /* ---------- Values ---------- */
    $ref   = $companyShort . '/EPC/' . str_pad($sales_data->id, 2, '0', STR_PAD_LEFT);
    $date  = date('d-m-Y', strtotime($sales_data->created_at));
    $kw    = $sales_data->pv_capacity_kw;
    $type  = trim($sales_data->quatation_type);
    $place = strtolower($type) === 'residential' ? 'home' : 'business';

    $meterExtra  = $sales_data->meter_charges_extra == 'Yes';
    $meter       = $meterExtra ? 0 : (float) $sales_data->meter_charges;
    $regFee      = (float) $sales_data->registration_fee;
    $otherAmount = (float) $sales_data->other_charge_amount;

    $baseCost  = (float) $calc['rate_per_kw_value'];
    $gstCost   = (float) $calc['rate_per_kw_value_gst'];
    $withGst   = $baseCost + $gstCost;
    $totalCost = $withGst + $meter + $regFee + $otherAmount;

    $included = ['GST'];
    if ($meter > 0)       $included[] = 'meter charges';
    if ($regFee > 0)      $included[] = 'registration charges';
    if ($otherAmount > 0) $included[] = 'other charges';
    $last = array_pop($included);
    $includedText = count($included) ? implode(', ', $included) . ' and ' . $last : $last;

    /* ---------- BOM rows ---------- */
    $makes = [];
    foreach ($sales_data->company as $c) { $makes[] = $c['name']; }

    $bom = [
        ['item' => 'Solar modules (' . e($sales_data->penal_type_name) . ')', 'qty' => $sales_data->penal_nos . ' Nos',
         'size' => $sales_data->panel_watt . ' Wp', 'make' => implode(' / ', $makes), 'bold' => true],
        ['item' => 'String-type grid-tied inverter', 'qty' => $sales_data->no_of_inveter . ' Nos',
         'size' => $sales_data->inveter_capacity . ' kW', 'make' => $sales_data->inveter_company_id, 'bold' => true],
    ];

    $note = 'If any material mentioned above is unavailable, it will be replaced with a comparable reputed brand to complete the project, without prior notice.';

    if ($technicalSpecification->count() > 0) {
        foreach ($technicalSpecification as $t) {
            if ($t['type'] === 'note') { $note = $t['itemDescription']; continue; }
            $bom[] = ['item' => $t['itemDescription'], 'qty' => $t['qty'], 'size' => $t['size'], 'make' => $t['make'], 'bold' => false];
        }
    } else {
        $defaults = [
            ['Module mounting structure &ndash; HDG iron, 80-micron zinc, SS 304 bolts', 'Set', $sales_data->structure ?: 'As per design', 'Reputed make'],
            ['AC distribution box', 'Nos', 'As per design', 'Reputed make'],
            ['DC distribution box', 'Nos', 'As per design', 'Reputed make'],
            ['AC cables', 'Mtr', 'As per design', 'Havells / Polycab / Equivalent'],
            ['DC cables', 'Mtr', 'As per design', 'Havells / Polycab / Equivalent'],
            ['LA cables', 'Mtr', 'As per design', 'Reputed make'],
            ['Earthing kit', 'Nos', 'As per design', 'Reputed make'],
            ['Lightning arrester system', 'Nos', 'As per design', 'Reputed make'],
            ['BOS', 'Nos', 'As per design', 'Reputed make'],
        ];
        foreach ($defaults as $d) {
            $bom[] = ['item' => $d[0], 'qty' => $d[1], 'size' => $d[2], 'make' => $d[3], 'bold' => false];
        }
    }

    $hasOther   = $otherAmount != 0;
    $firstLimit = $hasOther ? 9 : 11;              // rows that fit under the commercial offer
    $bomFirst   = array_slice($bom, 0, $firstLimit);
    $bomRest    = array_chunk(array_slice($bom, $firstLimit), 24);
    $totalPages = 4 + count($bomRest);

    $charges = [
        ['Complete EPC price (before GST)', '&#8377;' . $inr($baseCost), ''],
        ['Payable GST amount', '&#8377;' . $inr($gstCost),
         '70% of contract value as goods @ 5%, balance 30% as services @ 18% &nbsp;(&#8377;' . $inr($calc['rate_per_kw_gst']) . ' / kW)'],
        ['Total project cost with GST', '&#8377;' . $inr($withGst), ''],
        ['DISCOM meter connectivity charge (approx.)', $meterExtra ? '<span class="orange">Extra</span>' : '&#8377;' . $inr($meter), ''],
        ['Registration charges', '&#8377;' . $inr($regFee), ''],
    ];
    if ($hasOther) {
        $charges[] = [e($sales_data->other_charge_name), '&#8377;' . $inr($otherAmount), ''];
    }
@endphp
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>{{ ucfirst(strtolower($type)) }} Solar Proposal {{ $ref }}</title>
<style>
    @page { margin: 0; size: A4 portrait; }
    * { margin: 0; padding: 0; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #1f2933; line-height: 0.8; }
    .page { position: relative; width: 595pt; height: 841.8pt; overflow: hidden; }
    .break { page-break-after: always; }
    .a { position: absolute; }
    .nw { white-space: nowrap; }
    .b { font-weight: bold; }
    .r { text-align: right; }
    .c { text-align: center; }
    .orange { color: #ef7b00; }
    .grey { color: #6b7280; }
    .white { color: #ffffff; }
    .light { color: #b9c2cc; }
    .bg-dark { background-color: #1f2933; }
    .bg-orange { background-color: #ef7b00; }
    .bg-soft { background-color: #f5f6f8; }
    .label { font-size: 6.4pt; font-weight: bold; letter-spacing: 0.8pt; }
    .h1 { left: 30pt; top: 89.5pt; font-size: 21pt; font-weight: bold; }
    .h2 { left: 30pt; font-size: 12.8pt; font-weight: bold; }
    .h3 { left: 30pt; font-size: 10.5pt; font-weight: bold; }
    .bar { left: 30pt; top: 120.5pt; width: 39pt; height: 3.8pt; background-color: #ef7b00; }
    .para { left: 30pt; width: 540pt; font-size: 9pt; line-height: 11.8pt; }
    table { border-collapse: collapse; }
    td, th { vertical-align: middle; overflow: hidden; }

    .charges { width: 535.5pt; }
    .charges td { font-size: 9.4pt; padding: 0 16pt; }
    .charges .sub { font-size: 7.5pt; color: #6b7280; padding-top: 0; padding-bottom: 8pt; }

    .bom { width: 535.5pt; }
    .bom th { background-color: #1f2933; color: #fff; font-size: 7.9pt; text-align: left; padding: 0 9pt; height: 24pt; border-left: 0.5pt solid #4b5563; }
    .bom th.first, .bom td.first { border-left: 0; }
    .bom td { font-size: 7.9pt; line-height: 7.8pt; padding: 5.4pt 9pt 5.6pt 9pt; }
    .w1 { width: 12pt; } .w2 { width: 206.5pt; } .w3 { width: 34pt; } .w4 { width: 59.5pt; } .w5 { width: 131.5pt; }
    .bom tr.alt td { background-color: #f5f6f8; }

    .dot { position: absolute; left: 31pt; width: 3.8pt; height: 3.8pt; border-radius: 1.9pt; background-color: #ef7b00; }
    .li { position: absolute; left: 42pt; width: 524pt; font-size: 8.2pt; line-height: 9.8pt; }
</style>
</head>
<body>

{{-- ============================ PAGE 1 : COVER ============================ --}}
<div class="page break">
    <img class="a" src="{{ $img('logo.png') }}" style="left:31pt; top:20pt; width:96pt; height:28.8pt;">
    <div class="a r b orange nw" style="right:30pt; top:21pt; font-size:8.2pt; letter-spacing:0.5pt;">Ref: {{ $ref }}</div>
    <div class="a r grey nw" style="right:30pt; top:32.5pt; font-size:6.8pt;">Date: {{ $date }}</div>

    <img class="a" src="{{ $img('hero.png') }}" style="left:0; top:75pt; width:595.5pt; height:320.3pt;">
    <div class="a b orange nw" style="left:30pt; top:131pt; font-size:9pt; letter-spacing:1pt;">{{ strtoupper($type) }} SOLAR PROPOSAL</div>
    <div class="a b white" style="left:30pt; top:153pt; width:320pt; font-size:30pt; line-height:28.1pt;">Power your<br>{{ $place }} with<br><span class="orange">the sun.</span></div>
    <div class="a nw" style="left:30pt; top:290pt; font-size:8.6pt; color:#d5dbe2;">Grid-tied {{ $kw }} kW rooftop system &nbsp;&bull;&nbsp; Turnkey EPC</div>

    <div class="a" style="left:30pt; top:401pt; width:534pt; height:64.5pt; border:0.75pt solid #e3e6ea;"></div>
    <div class="a bg-orange" style="left:30pt; top:401pt; width:4pt; height:66pt;"></div>
    <div class="a label grey nw" style="left:50pt; top:413pt;">PREPARED FOR</div>
    <div class="a b" style="left:50pt; top:426pt; width:340pt; height:17pt; overflow:hidden; font-size:14.2pt;">{{ $sales_data->name }}</div>
    <div class="a grey" style="left:50pt; top:445.5pt; width:360pt; height:19pt; overflow:hidden; font-size:7.9pt; line-height:7.5pt;">{{ $sales_data->address }} &nbsp;&bull;&nbsp; {{ $sales_data->mobile }}</div>
    <div class="a label grey r nw" style="right:43pt; top:413pt;">QUOTATION NO.</div>
    <div class="a b orange r nw" style="right:43pt; top:426pt; font-size:14.2pt;">{{ $ref }}</div>

    @foreach ([
        [30,    'bg-dark',   'light', 'white', 'light', 'SYSTEM SIZE',   $kw . ' kW',                 e($sales_data->penal_nos) . ' &times; ' . e($sales_data->panel_watt) . ' Wp panels'],
        [167.2, 'bg-soft',   'grey',  '',      'grey',  'PROJECT COST',  '&#8377;' . $inr($baseCost), 'Before GST'],
        [304.5, 'bg-soft',   'grey',  '',      'grey',  'GST',           '&#8377;' . $inr($gstCost),  '5% goods + 18% services'],
        [441.8, 'bg-orange', 'white', 'white', 'white', 'TOTAL PAYABLE', '&#8377;' . $inr($totalCost), 'GST' . ($regFee > 0 ? ' + registration' : '') . ' incl.'],
    ] as $card)
        <div class="a {{ $card[1] }}" style="left:{{ $card[0] }}pt; top:480pt; width:123.8pt; height:84pt; border-radius:6pt;"></div>
        <div class="a label nw {{ $card[2] }}" style="left:{{ $card[0] + 12 }}pt; top:492pt;">{{ $card[5] }}</div>
        <div class="a b nw {{ $card[3] }}" style="left:{{ $card[0] + 12 }}pt; top:509pt; font-size:15pt;">{!! $card[6] !!}</div>
        <div class="a nw {{ $card[4] }}" style="left:{{ $card[0] + 12 }}pt; top:535.5pt; font-size:6.8pt;">{!! $card[7] !!}</div>
    @endforeach

    <div class="a" style="left:30pt; top:573pt; width:535.5pt; height:30pt; background-color:#fff4e5; border-radius:5pt;"></div>
    <div class="a nw" style="left:42pt; top:584pt; font-size:7.9pt;"><b>Subject:</b> Design, supply, engineering, installation &amp; commissioning of grid-tied {{ $kw }} kW solar power generating system.</div>

    <div class="a b" style="left:30pt; top:616pt; font-size:10.1pt;">Respected Sir,</div>
    <div class="a para" style="top:636pt;">Thank you for showing interest in our grid-connected solar system. We are pleased to submit our most competitive<br>offer for a {{ $kw }} kW solar on-grid rooftop system as per your requirement.</div>
    <div class="a para" style="top:674pt;">The price quoted is for a turnkey project, including installation and commissioning of the system at your premises.<br>Please feel free to write or speak to us for any query or clarification.</div>
    <div class="a para" style="top:712pt;">We look forward to hearing from you shortly.</div>

    <div class="a" style="left:30pt; top:736pt; width:535.5pt; height:0.75pt; background-color:#e3e6ea;"></div>
    <div class="a grey nw" style="left:30pt; top:746pt; font-size:7.9pt;">Sunniest regards, &nbsp;For, {{ $companyName }}</div>
    <div class="a b nw" style="left:30pt; top:759pt; font-size:10.5pt;">{{ $sales_data->agent_name }}</div>
    <div class="a grey nw" style="left:30pt; top:773.5pt; font-size:7.1pt;">Authorised Person &nbsp;&bull;&nbsp; {{ $sales_data->agent_mobile }}</div>

    <div class="a bg-orange" style="left:0; top:802.5pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-dark" style="left:0; top:805.5pt; width:595.5pt; height:36.5pt;"></div>
    <div class="a white nw" style="left:31pt; top:815.5pt; font-size:6.8pt;">{{ $companyEmail }} &nbsp; | &nbsp; {{ $companyWebsite }}</div>
    <div class="a b orange r nw" style="right:30pt; top:815.5pt; font-size:6.8pt;">1 / {{ $totalPages }}</div>
</div>

{{-- ============================ PAGE 2 : HOW IT WORKS ============================ --}}
<div class="page break">
    <img class="a" src="{{ $img('logo.png') }}" style="left:31pt; top:20pt; width:96pt; height:28.8pt;">
    <div class="a r b orange nw" style="right:30pt; top:21pt; font-size:8.2pt; letter-spacing:0.5pt;">YOUR SOLAR SYSTEM</div>
    <div class="a r grey nw" style="right:30pt; top:32.5pt; font-size:6.8pt;">Ref: {{ $ref }} &nbsp;&bull;&nbsp; {{ $date }}</div>
    <div class="a bg-dark" style="left:0; top:66pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-orange" style="left:0; top:66pt; width:127.5pt; height:3pt;"></div>

    <div class="a h1 nw">How it works</div>
    <div class="a bar"></div>
    <div class="a grey nw" style="left:30pt; top:135pt; font-size:9pt;">Sunlight to savings &mdash; the flow of your {{ $kw }} kW grid-tied system.</div>
    <img class="a" src="{{ $img('flow.png') }}" style="left:30pt; top:161pt; width:535.5pt; height:219pt;">

    <div class="a h2 nw" style="top:400pt;">Who does what</div>
    <div class="a bg-dark" style="left:30pt; top:423pt; width:261pt; height:236pt; border-radius:7pt;"></div>
    <div class="a bg-orange" style="left:44pt; top:434pt; width:83pt; height:12pt; border-radius:6pt;"></div>
    <div class="a label white nw" style="left:52pt; top:437pt;">RADIANT SCOPE</div>
    @foreach (['HDG module mounting structure', 'Solar modules', 'Inverters', 'Cable trays and conduits', 'AC / DC cables', 'LT panels',
               'Earthing system with conventional LA', 'Civil foundations for mounting structure', 'Online monitoring system',
               'Testing and commissioning', 'CEIG and net-metering approval'] as $i => $text)
        <div class="a bg-orange" style="left:44pt; top:{{ 455.5 + $i * 18.1 }}pt; width:11pt; height:11pt; border-radius:5.5pt;"></div>
        <div class="a b white" style="left:46.5pt; top:{{ 457.3 + $i * 18.1 }}pt; font-size:6.8pt;">&#10003;</div>
        <div class="a white nw" style="left:62pt; top:{{ 457 + $i * 18.1 }}pt; font-size:7.9pt;">{{ $text }}</div>
    @endforeach

    <div class="a" style="left:304.5pt; top:423pt; width:259.5pt; height:106.5pt; border:0.75pt solid #e3e6ea; border-radius:7pt;"></div>
    <div class="a bg-dark" style="left:318.8pt; top:434pt; width:76.5pt; height:12pt; border-radius:6pt;"></div>
    <div class="a label white nw" style="left:326pt; top:437pt;">OWNER SCOPE</div>
    @foreach (['Water and electricity for construction and O&M', 'Retrofitting of existing facility',
               'Statutory fees for govt. approvals', 'Material security at site during construction'] as $i => $text)
        <div class="a" style="left:318.8pt; top:{{ 455.5 + $i * 18.1 }}pt; width:11pt; height:11pt; border-radius:5.5pt; background-color:#6b7280;"></div>
        <div class="a" style="left:322.8pt; top:{{ 459.5 + $i * 18.1 }}pt; width:3pt; height:3pt; border-radius:1.5pt; background-color:#fff;"></div>
        <div class="a nw" style="left:336pt; top:{{ 457 + $i * 18.1 }}pt; font-size:7.9pt;">{{ $text }}</div>
    @endforeach

    <div class="a bg-orange" style="left:304.5pt; top:542pt; width:10pt; height:57pt; border-radius:5pt;"></div>
    <div class="a" style="left:308pt; top:542pt; width:256pt; height:55.5pt; background-color:#fff; border:0.75pt solid #e3e6ea; border-radius:4pt;"></div>
    <div class="a label grey nw" style="left:322pt; top:553pt;">OPERATION &amp; MAINTENANCE</div>
    <div class="a" style="left:322pt; top:564pt; width:240pt; font-size:7.9pt; line-height:9.4pt;">Operation and maintenance of the plant (cleaning of the<br>system) is in the customer scope.</div>

    <div class="a h2 nw" style="top:679pt;">Your journey</div>
    <div class="a" style="left:83pt; top:717pt; width:429pt; height:2pt; background-color:#e3e6ea;"></div>
    @foreach ([['Accept offer', 'Approve the quotation'], ['10% advance', 'With purchase order'], ['90% payment', 'Before material dispatch'],
               ['Installation', 'Delivery ~90 days from PO'], ['Commissioning', 'Plant handed over']] as $i => $step)
        <div class="a" style="left:{{ 69.3 + $i * 107.1 }}pt; top:704.4pt; width:23.5pt; height:23.5pt; border:2.4pt solid #ef7b00; border-radius:14.2pt; background-color:#fff;"></div>
        <div class="a b orange c" style="left:{{ 69.3 + $i * 107.1 }}pt; top:712.5pt; width:28.4pt; font-size:10.5pt;">{{ $i + 1 }}</div>
        <div class="a b c" style="left:{{ 30 + $i * 107.1 }}pt; top:741pt; width:107pt; font-size:8.2pt;">{{ $step[0] }}</div>
        <div class="a grey c" style="left:{{ 30 + $i * 107.1 }}pt; top:754.5pt; width:107pt; font-size:6.8pt;">{{ $step[1] }}</div>
    @endforeach

    <div class="a bg-orange" style="left:0; top:802.5pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-dark" style="left:0; top:805.5pt; width:595.5pt; height:36.5pt;"></div>
    <div class="a white nw" style="left:31pt; top:815.5pt; font-size:6.8pt;">{{ $companyEmail }} &nbsp; | &nbsp; {{ $companyWebsite }}</div>
    <div class="a b orange r nw" style="right:30pt; top:815.5pt; font-size:6.8pt;">2 / {{ $totalPages }}</div>
</div>

{{-- ============================ PAGE 3 : COMMERCIAL OFFER + BOM ============================ --}}
<div class="page break">
    <img class="a" src="{{ $img('logo.png') }}" style="left:31pt; top:20pt; width:96pt; height:28.8pt;">
    <div class="a r b orange nw" style="right:30pt; top:21pt; font-size:8.2pt; letter-spacing:0.5pt;">{{ strtoupper($type) }} OFFER</div>
    <div class="a r grey nw" style="right:30pt; top:32.5pt; font-size:6.8pt;">Ref: {{ $ref }} &nbsp;&bull;&nbsp; {{ $date }}</div>
    <div class="a bg-dark" style="left:0; top:66pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-orange" style="left:0; top:66pt; width:127.5pt; height:3pt;"></div>

    <div class="a h1 nw">{{ ucfirst(strtolower($type)) }} Offer</div>
    <div class="a bar"></div>
    <div class="a grey para" style="top:132pt;">Complete EPC price for design, engineering, supply, installation and testing of a {{ $kw }} kW grid-tied solar power<br>generating system.</div>

    @php
        $y = 199;                       // running top position of the price rows
        $rows = [];
        foreach ($charges as $i => $row) {
            $h = $row[2] ? 49.5 : ($hasOther ? 28 : 32);
            $rows[] = [$y, $h, $i % 2 == 0, $row];
            $y += $h;
        }
        $totalTop = $y + 12;
        $bomTitle = $totalTop + 80;
    @endphp
    <div class="a" style="left:30pt; top:172pt; width:534pt; height:{{ $y - 172 }}pt; border:0.75pt solid #e3e6ea;"></div>
    <div class="a grey nw" style="left:46pt; top:185.5pt; font-size:7.5pt;">Rate &nbsp;&#8377;{{ $inr($calc['val4'], 2) }} / kW &nbsp;&times;&nbsp; {{ $kw }} kW</div>
    @foreach ($rows as $r)
        @if ($r[2])
            <div class="a bg-soft" style="left:30.75pt; top:{{ $r[0] }}pt; width:534pt; height:{{ $r[1] }}pt;"></div>
        @endif
        @php $textTop = $r[0] + ($r[3][2] ? 11.8 : ($r[1] - 10) / 2 + 0.8); @endphp
        <div class="a nw" style="left:46pt; top:{{ $textTop }}pt; font-size:9.4pt;">{!! $r[3][0] !!}</div>
        <div class="a b r nw" style="right:47pt; top:{{ $textTop }}pt; font-size:9.4pt;">{!! $r[3][1] !!}</div>
        @if ($r[3][2])
            <div class="a grey nw" style="left:46pt; top:{{ $r[0] + 32 }}pt; font-size:7.5pt;">{!! $r[3][2] !!}</div>
        @endif
    @endforeach

    <div class="a bg-dark" style="left:30pt; top:{{ $totalTop }}pt; width:400pt; height:56pt; border-radius:6pt;"></div>
    <div class="a bg-orange" style="left:378pt; top:{{ $totalTop }}pt; width:187.5pt; height:56pt;"></div>
    <div class="a label orange nw" style="left:46pt; top:{{ $totalTop + 15.5 }}pt; font-size:7.1pt;">TOTAL PROJECT COST (PAYABLE)</div>
    <div class="a light nw" style="left:46pt; top:{{ $totalTop + 30 }}pt; font-size:7.9pt;">Includes {{ $includedText }}</div>
    <div class="a b white r nw" style="right:44pt; top:{{ $totalTop + 17 }}pt; font-size:22pt;">&#8377;{{ $inr($totalCost) }}</div>

    <div class="a h2 nw" style="top:{{ $bomTitle }}pt;">Technical Specifications &amp; BOM</div>
    <div class="a" style="left:30pt; top:{{ $bomTitle + 24 }}pt; width:535.5pt;">
        <table class="bom">
            <tr>
                <th class="first w1">#</th><th class="w2">Item</th><th class="w3">Qty</th>
                <th class="w4">Size</th><th class="w5">Make</th>
            </tr>
            @foreach ($bomFirst as $i => $row)
                <tr class="{{ $i % 2 ? 'alt' : '' }}">
                    <td class="first w1">{{ $i + 1 }}</td>
                    <td class="w2 {{ $row['bold'] ? 'b' : '' }}">{!! $row['item'] !!}</td>
                    <td class="w3">{{ $row['qty'] }}</td>
                    <td class="w4">{{ $row['size'] }}</td>
                    <td class="w5 {{ $row['bold'] ? 'b' : '' }}">{{ $row['make'] }}</td>
                </tr>
            @endforeach
        </table>
        @if (count($bomRest) == 0)
            <div class="grey" style="padding-top:7pt; font-size:7.1pt; line-height:8.6pt;">Note: {!! $note !!}</div>
        @endif
    </div>

    <div class="a bg-orange" style="left:0; top:802.5pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-dark" style="left:0; top:805.5pt; width:595.5pt; height:36.5pt;"></div>
    <div class="a white nw" style="left:31pt; top:815.5pt; font-size:6.8pt;">{{ $companyEmail }} &nbsp; | &nbsp; {{ $companyWebsite }}</div>
    <div class="a b orange r nw" style="right:30pt; top:815.5pt; font-size:6.8pt;">3 / {{ $totalPages }}</div>
</div>

{{-- ============ Extra BOM pages (only when the specification list is long) ============ --}}
@foreach ($bomRest as $p => $chunk)
<div class="page break">
    <img class="a" src="{{ $img('logo.png') }}" style="left:31pt; top:20pt; width:96pt; height:28.8pt;">
    <div class="a r b orange nw" style="right:30pt; top:21pt; font-size:8.2pt; letter-spacing:0.5pt;">TECHNICAL SPECIFICATIONS</div>
    <div class="a r grey nw" style="right:30pt; top:32.5pt; font-size:6.8pt;">Ref: {{ $ref }} &nbsp;&bull;&nbsp; {{ $date }}</div>
    <div class="a bg-dark" style="left:0; top:66pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-orange" style="left:0; top:66pt; width:127.5pt; height:3pt;"></div>
    <div class="a" style="left:30pt; top:90pt; width:535.5pt;">
        <table class="bom">
            <tr>
                <th class="first w1">#</th><th class="w2">Item</th><th class="w3">Qty</th>
                <th class="w4">Size</th><th class="w5">Make</th>
            </tr>
            @foreach ($chunk as $i => $row)
                <tr class="{{ $i % 2 ? 'alt' : '' }}">
                    <td class="first w1">{{ $firstLimit + $p * 24 + $i + 1 }}</td>
                    <td class="w2">{!! $row['item'] !!}</td><td class="w3">{{ $row['qty'] }}</td><td class="w4">{{ $row['size'] }}</td><td class="w5">{{ $row['make'] }}</td>
                </tr>
            @endforeach
        </table>
        @if ($p == count($bomRest) - 1)
            <div class="grey" style="padding-top:7pt; font-size:7.1pt; line-height:8.6pt;">Note: {!! $note !!}</div>
        @endif
    </div>
    <div class="a bg-orange" style="left:0; top:802.5pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-dark" style="left:0; top:805.5pt; width:595.5pt; height:36.5pt;"></div>
    <div class="a white nw" style="left:31pt; top:815.5pt; font-size:6.8pt;">{{ $companyEmail }} &nbsp; | &nbsp; {{ $companyWebsite }}</div>
    <div class="a b orange r nw" style="right:30pt; top:815.5pt; font-size:6.8pt;">{{ 4 + $p }} / {{ $totalPages }}</div>
</div>
@endforeach

{{-- ============================ LAST PAGE : TERMS ============================ --}}
<div class="page">
    <img class="a" src="{{ $img('logo.png') }}" style="left:31pt; top:20pt; width:96pt; height:28.8pt;">
    <div class="a r b orange nw" style="right:30pt; top:21pt; font-size:8.2pt; letter-spacing:0.5pt;">TERMS &amp; CONDITIONS</div>
    <div class="a r grey nw" style="right:30pt; top:32.5pt; font-size:6.8pt;">Ref: {{ $ref }} &nbsp;&bull;&nbsp; {{ $date }}</div>
    <div class="a bg-dark" style="left:0; top:66pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-orange" style="left:0; top:66pt; width:127.5pt; height:3pt;"></div>

    <div class="a h1 nw">Warranty &amp; Terms</div>
    <div class="a bar"></div>

    @if ($useDbPolicy)
        <div class="a" style="left:30pt; top:136pt; width:535.5pt; height:420pt; overflow:hidden; font-size:8.2pt; line-height:9.8pt;">{!! $policy_data->policy !!}</div>
    @else
        @foreach ([
            [30,    '25 yrs', 'Solar modules',     '5 yrs against defects. 90%<br>output first 10 yrs, 80% output<br>next 15 yrs.'],
            [167.2, '10 yrs', 'Inverter',          'As per inverter manufacturer\'s<br>terms and conditions.'],
            [304.5, '1 yr',   'Balance of system', 'Warranty on the balance of<br>the system.'],
            [441.8, '1 yr',   'Workmanship',       'Installation workmanship<br>warranty.'],
        ] as $w)
            <div class="a bg-orange" style="left:{{ $w[0] }}pt; top:136pt; width:123.8pt; height:14pt; border-radius:6pt;"></div>
            <div class="a bg-soft" style="left:{{ $w[0] }}pt; top:139pt; width:123.8pt; height:100.5pt; border-radius:4pt 4pt 6pt 6pt;"></div>
            <div class="a b nw" style="left:{{ $w[0] + 10 }}pt; top:153pt; font-size:19.5pt;">{{ $w[1] }}</div>
            <div class="a b orange nw" style="left:{{ $w[0] + 10 }}pt; top:178pt; font-size:7.9pt;">{{ $w[2] }}</div>
            <div class="a grey" style="left:{{ $w[0] + 10 }}pt; top:193pt; width:110pt; font-size:6.6pt; line-height:7.4pt;">{!! $w[3] !!}</div>
        @endforeach

        <div class="a h3 nw" style="top:257pt;">Warranty exclusions</div>
        <div class="dot" style="top:284.3pt;"></div><div class="li" style="top:280pt;">Breakage of panels or any other equipment is not covered under warranty.</div>
        <div class="dot" style="top:301.8pt;"></div><div class="li" style="top:297.5pt;">Products damaged, misused, abnormally handled, or not maintained as per the product manual.</div>
        <div class="dot" style="top:319.3pt;"></div><div class="li" style="top:315pt;">Unauthorised tampering with electrical parts and connections.</div>
        <div class="dot" style="top:337.3pt;"></div><div class="li" style="top:333pt;">Abnormal environmental conditions such as acid rain, earthquake, heavy wind, rains, etc.</div>

        <div class="a h3 nw" style="top:359pt;">Payment terms</div>
        <div class="a bg-dark" style="left:30pt; top:380pt; width:261pt; height:43.5pt; border-radius:7pt;"></div>
        <div class="a bg-orange" style="left:304.5pt; top:380pt; width:261pt; height:43.5pt; border-radius:7pt;"></div>
        <div class="a b orange nw" style="left:45pt; top:393pt; font-size:16.5pt;">10%</div>
        <div class="a white nw" style="left:98pt; top:399.5pt; font-size:8.6pt;">Advance with purchase order</div>
        <div class="a b white nw" style="left:320pt; top:393pt; font-size:16.5pt;">90%</div>
        <div class="a white nw" style="left:373pt; top:399.5pt; font-size:8.6pt;">Before material dispatch</div>

        <div class="a h3 nw" style="top:439pt;">Delivery, insurance &amp; validity</div>
        <div class="dot" style="top:466.3pt;"></div><div class="li" style="top:462pt;">Delivery: normally 90 days from the date of PO, subject to all legal procedures and sanctions from concerned Govt.<br>departments.</div>
        <div class="dot" style="top:497.3pt;"></div><div class="li" style="top:493pt;">Insurance: after commissioning the plant is handed over to the client, who arranges suitable asset insurance for the PV<br>system.</div>
        <div class="dot" style="top:528.8pt;"></div><div class="li" style="top:524.5pt;">Validity: this offer remains open for acceptance for 7 days from the date of the offer.</div>
    @endif

    <div class="a" style="left:30pt; top:550pt; width:534pt; height:106pt; border:0.75pt solid #e3e6ea;"></div>
    <div class="a bg-orange" style="left:30pt; top:550pt; width:4pt; height:107.5pt;"></div>
    <div class="a label grey nw" style="left:51pt; top:566pt;">PURCHASE ORDER IN FAVOUR OF</div>
    <div class="a b nw" style="left:51pt; top:581pt; font-size:10.5pt;">{{ $companyName }}</div>
    <div class="a grey" style="left:51pt; top:601pt; width:240pt; font-size:7.1pt; line-height:8.6pt;">{!! $companyAddress !!}</div>
    <div class="a b nw" style="left:51pt; top:632pt; font-size:7.9pt;">GSTIN: {{ $companyGstin }}</div>

    <div class="a label grey nw" style="left:304pt; top:566pt;">BANK DETAILS</div>
    @if (trim($sales_data->holder_name) !== trim($companyName))
        <div class="a nw grey" style="left:304pt; top:640pt; font-size:7.1pt;">A/c name: {{ $sales_data->holder_name }}</div>
    @endif
    @foreach (['Bank' => $sales_data->bank_name, 'A/c No.' => $sales_data->account_number,
               'IFSC' => $sales_data->ifsc_number, 'Branch' => $sales_data->branch] as $label => $value)
        <div class="a grey nw" style="left:304pt; top:{{ 582.5 + $loop->index * 14 }}pt; font-size:8.2pt;">{{ $label }}</div>
        <div class="a b nw" style="left:356pt; top:{{ 582.5 + $loop->index * 14 }}pt; font-size:8.2pt;">{{ $value }}</div>
    @endforeach

    <div class="a bg-dark" style="left:30pt; top:672pt; width:400pt; height:79pt; border-radius:7pt;"></div>
    <div class="a bg-orange" style="left:408pt; top:672pt; width:157.5pt; height:79pt;"></div>
    <div class="a b white nw" style="left:48pt; top:689pt; font-size:12.8pt;">Ready to go solar?</div>
    <div class="a light" style="left:48pt; top:708pt; width:350pt; font-size:7.9pt; line-height:10.6pt;">Call {{ $sales_data->agent_name }} on {{ $sales_data->agent_mobile }}<br>or write to {{ $companyEmail }}</div>
    <div class="a label white c" style="left:408pt; top:697pt; width:157.5pt;">CALL US</div>
    <div class="a b white c" style="left:408pt; top:710pt; width:157.5pt; font-size:14.5pt;">{{ $sales_data->agent_mobile }}</div>

    <div class="a bg-orange" style="left:0; top:802.5pt; width:595.5pt; height:3pt;"></div>
    <div class="a bg-dark" style="left:0; top:805.5pt; width:595.5pt; height:36.5pt;"></div>
    <div class="a white nw" style="left:31pt; top:815.5pt; font-size:6.8pt;">{{ $companyEmail }} &nbsp; | &nbsp; {{ $companyWebsite }}</div>
    <div class="a b orange r nw" style="right:30pt; top:815.5pt; font-size:6.8pt;">{{ $totalPages }} / {{ $totalPages }}</div>
</div>
</body>
</html>