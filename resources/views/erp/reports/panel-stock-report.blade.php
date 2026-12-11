@extends('layouts.app')
@section('title', 'Panel Stock Report')
@section('content')
<style>
.psr .note{font-size:12px;color:#6e6b7b;margin:2px 0 10px}
.psr .kp{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.psr .k{background:#f8f8f8;border:1px solid #ebe9f1;border-radius:10px;padding:10px 12px}.psr .k span{font-size:12px;color:#6e6b7b}.psr .k b{display:block;font-size:22px;font-weight:500;color:#5e5873}.psr .k small{font-size:12px;color:#6e6b7b}
.psr .k.hi{border:2px solid #f0b067}
.psr .sc{overflow-x:auto}.psr table{border-collapse:collapse;font-size:13px;width:100%}
.psr th,.psr td{padding:8px;border-bottom:1px solid #ebe9f1;text-align:right;white-space:nowrap;vertical-align:middle}
.psr th{font-weight:600;color:#6e6b7b;background:#f8f8f8}
.psr th:first-child,.psr td:first-child{text-align:left}
.psr td small{display:block;font-size:11px;color:#6e6b7b}
.psr .bar{width:90px;height:6px;border-radius:3px;background:#ebe9f1;display:inline-block;vertical-align:middle;overflow:hidden}.psr .bar u{display:block;height:100%;background:#f47230}
.psr .s{font-size:11px;padding:2px 8px;border-radius:10px;border:1px solid;display:inline-block}
.psr .qbtn{font-size:12px;padding:4px 9px;border:1px solid #d8d6de;background:#fff;border-radius:8px;color:#5e5873}
.psr .qbtn:hover{background:#f8f8f8}

</style>
<div class="row psr">
    <div class="col-12 mt-2">
        <div class="card p-1">
            <form method="GET" action="{{ route('reports.panel-stock-report') }}" id="psrForm">
                <div class="row">
                    <div class="col-12"><h3>Panel Stock at a Glance</h3></div>
                    <div class="col-sm-12 col-md-4 col-lg-2 pe-50 custom-input-group">
                        <label class="form-label" for="start_date">From Date</label>
                        <input type="text" class="form-control" name="start_date" id="start_date" value="{{ $startDate ?? '' }}" placeholder="dd-mm-yyyy">
                    </div>
                    <div class="col-sm-12 col-md-4 col-lg-2 ps-50 pe-50 custom-input-group">
                        <label class="form-label" for="end_date">To Date</label>
                        <input type="text" class="form-control" name="end_date" id="end_date" value="{{ $endDate ?? '' }}" placeholder="dd-mm-yyyy">
                    </div>
                    <div class="col-sm-12 col-md-4 col-lg-2 ps-50 pe-50 custom-input-group">
                        <label class="form-label" for="panel_id">Company</label>
                        <select class="form-select select2" name="panel_id" id="panel_id">
                            <option value="">All</option>
                            @foreach (($panelOptions ?? collect()) as $panel)
                                <option value="{{ $panel['id'] }}" {{ (string) ($panelId ?? '') === (string) $panel['id'] ? 'selected' : '' }}>{{ $panel['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-12 col-md-4 col-lg-2 ps-50 pe-50 custom-input-group">
                        <label class="form-label" for="panel_watt_id">Watt</label>
                        <select class="form-select select2" name="panel_watt_id" id="panel_watt_id">
                            <option value="">All</option>
                            @foreach (($panelWattOptions ?? collect()) as $watt)
                                <option value="{{ $watt['id'] }}" {{ (string) ($panelWattId ?? '') === (string) $watt['id'] ? 'selected' : '' }}>{{ $watt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-12 col-md-4 col-lg-2 ps-50 custom-input-group">
                        <label class="form-label" for="panel_type">Type</label>
                        <select class="form-select select2" name="panel_type" id="panel_type">
                            <option value="">All</option>
                            @foreach (($panelTypeOptions ?? collect()) as $type)
                                <option value="{{ $type }}" {{ (string) ($panelType ?? '') === (string) $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-12 col-md-4 col-lg-2 custom-input-group pt-2">
                        <button class="btn btn-gradient-primary btn-sm" type="submit" data-bs-toggle="tooltip" title="Filter"><i data-feather='search'></i></button>
                        <a class="btn btn-gradient-danger btn-sm ms-20" href="{{ route('reports.panel-stock-report') }}" data-bs-toggle="tooltip" title="Reset"><i data-feather='x'></i></a>
                        <button class="btn btn-gradient-success btn-sm ms-25" type="button" id="downloadExcel" data-bs-toggle="tooltip" title="Download Excel"><i data-feather='download'></i></button>
                    </div>
                </div>
            </form>
            <div class="d-flex flex-wrap gap-50 mt-1">
                <button type="button" class="qbtn" data-range="all">Full period</button>
                <button type="button" class="qbtn" data-range="7">Last 7 days</button>
                <button type="button" class="qbtn" data-range="30">Last 30 days</button>
                <button type="button" class="qbtn" data-range="month">This month</button>
                <button type="button" class="qbtn" data-range="lastmonth">Last month</button>
                <span class="ms-auto d-flex gap-50">
                    <button type="button" class="btn btn-sm btn-primary" id="mPanels">Panels</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="mKw">kW</button>
                </span>
            </div>
            <p class="note mt-1 mb-0" id="psrInfo"></p>
        </div>
    </div>

    <div class="col-12">
        <div class="card p-1">
            <div class="kp" id="kp"></div>
        </div>
    </div>

    <div class="col-12">
        <div class="card p-1">
            <h4 class="mb-1">Every panel type (most stock first)</h4>
            <div class="sc">
                <table id="psrTable">
                    <thead>
                        <tr>
                            <th>Panel</th>
                            <th>Opening</th>
                            <th>Receipt</th>
                            <th>Issue</th>
                            <th>Return/Adj</th>
                            <th>Closing</th>
                            <th>Issued %</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot></tfoot>
                </table>
            </div>
            <p class="note mt-1 mb-0">Opening = stock before the From date. Closing = Opening + Receipt − Issue + Return/Adj. "Check" = opening came out negative, so the report numbers do not add up for that row. Without From date, closing uses current warehouse stock.</p>
        </div>
    </div>
</div>
@endsection

@section('pagescript')
<script>
(function(){
    const RAW = @json($rows);
    let mode = 0;
    const fmtQty = (n) => Number(n||0).toLocaleString('en-IN', {maximumFractionDigits:2});
    const fmtKw = (n) => Number(n||0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
    function val(r,k){ return mode===0 ? Number(r[k]||0) : (Number(r[k]||0) * Number(r.watt||0) / 1000); }
    function fmt(x){ return mode===0 ? fmtQty(x) : fmtKw(x); }
    function other(r,k){ return mode===0 ? fmtKw((Number(r[k]||0) * Number(r.watt||0))/1000) + ' kW' : fmtQty(Number(r[k]||0)) + ' panels'; }
    function render(){
        $('#mPanels').toggleClass('btn-primary', mode===0).toggleClass('btn-outline-primary', mode!==0);
        $('#mKw').toggleClass('btn-primary', mode===1).toggleClass('btn-outline-primary', mode!==1);
        const T={opening:0,receipt:0,issue:0,return_adj:0,closing:0};
        RAW.forEach(r=>{ ['opening','receipt','issue','return_adj','closing'].forEach(k=>T[k]+=Number(r[k]||0)); });
        const TK={}; ['opening','receipt','issue','return_adj','closing'].forEach(k=>TK[k]=RAW.reduce((s,r)=>s+(Number(r[k]||0)*Number(r.watt||0)/1000),0));
        const cards=[
            ['Opening','opening',false],['+ Receipt','receipt',false],['− Issue','issue',false],['± Return/Adj','return_adj',false],['= Closing stock','closing',true]
        ];
        const kp=document.getElementById('kp'); kp.innerHTML='';
        cards.forEach(c=>{
            const d=document.createElement('div'); d.className='k'+(c[2]?' hi':'');
            d.innerHTML='<span>'+c[0]+'</span><b>'+(mode===0?fmtQty(T[c[1]]):fmtKw(TK[c[1]])+' kW')+'</b><small>'+(mode===0?fmtKw(TK[c[1]])+' kW':fmtQty(T[c[1]])+' panels')+'</small>';
            kp.appendChild(d);
        });
        const tbody=$('#psrTable tbody').empty();
        const rows=RAW.slice().sort((a,b)=>Number(b.closing)-Number(a.closing));
        rows.forEach(r=>{
            let tr='<tr><td>'+r.name+'</td>';
            ['opening','receipt','issue','return_adj','closing'].forEach(k=>{
                tr+='<td>'+fmt(val(r,k))+'<small>'+other(r,k)+'</small></td>';
            });
            const denom=Number(r.opening||0)+Number(r.receipt||0);
            const pct=denom>0 ? (Number(r.issue||0)/denom*100) : null;
            const pctTxt=pct===null?'–':pct.toLocaleString('en-IN',{maximumFractionDigits:1})+'%';
            const bar=pct===null?'':('<span class="bar"><u style="width:'+Math.min(100,Math.max(0,pct))+'%"></u></span>');
            const status=Number(r.opening)<0?['Check','#b26a00']:(Number(r.closing)===0?['Out','#c62828']:['In stock','#1b7f3b']);
            tr+='<td>'+(pct===null?'–':(pctTxt+' '+bar))+'</td><td><span class="s" style="color:'+status[1]+';border-color:'+status[1]+'">'+status[0]+'</span></td></tr>';
            tbody.append(tr);
        });
        const tfoot=$('#psrTable tfoot').empty();
        if(rows.length){
            let tr='<tr style="font-weight:600;background:#f8f8f8"><td>Total</td>';
            ['opening','receipt','issue','return_adj','closing'].forEach(k=>{
                tr+='<td>'+(mode===0?fmtQty(T[k]):fmtKw(TK[k]))+'<small>'+(mode===0?fmtKw(TK[k])+' kW':fmtQty(T[k])+' panels')+'</small></td>';
            });
            tr+='<td></td><td></td></tr>';
            tfoot.append(tr);
        }
        const from=$('#start_date').val()||'start';
        const to=$('#end_date').val()||'end';
        $('#psrInfo').text('Showing '+rows.length+' panel types for '+from+' to '+to+'.');
    }
    $('#mPanels').on('click', function(){ mode=0; render(); });
    $('#mKw').on('click', function(){ mode=1; render(); });
    if ($.fn.select2) {
        $('#panel_id, #panel_watt_id, #panel_type').each(function () {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({ width: '100%' });
            }
        });
    }
    function iso(d){ return d.toISOString().slice(0,10); }
    $('.qbtn').on('click', function(){
        const r=$(this).data('range'); const now=new Date(); let from='', to='';
        if(r==='all'){ from=''; to=''; }
        else if(r==='7'){ to=iso(now); const d=new Date(now); d.setDate(d.getDate()-6); from=iso(d); }
        else if(r==='30'){ to=iso(now); const d=new Date(now); d.setDate(d.getDate()-29); from=iso(d); }
        else if(r==='month'){ from=iso(new Date(now.getFullYear(), now.getMonth(),1)); to=iso(new Date(now.getFullYear(), now.getMonth()+1,0)); }
        else if(r==='lastmonth'){ from=iso(new Date(now.getFullYear(), now.getMonth()-1,1)); to=iso(new Date(now.getFullYear(), now.getMonth(),0)); }
        const sf = $('#start_date')[0]._flatpickr;
        const ef = $('#end_date')[0]._flatpickr;
        if (from) { sf ? sf.setDate(from, false, 'Y-m-d') : $('#start_date').val(from); } else { sf ? sf.clear() : $('#start_date').val(''); }
        if (to) { ef ? ef.setDate(to, false, 'Y-m-d') : $('#end_date').val(to); } else { ef ? ef.clear() : $('#end_date').val(''); }
        $('#psrForm').submit();
    });
    if (typeof flatpickr !== 'undefined') {
        flatpickr('#start_date', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y' });
        flatpickr('#end_date', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y' });
    }
    $('#downloadExcel').on('click', function () {
        const params = new URLSearchParams(new FormData(document.getElementById('psrForm')));
        params.set('download', 'excel');
        window.location = "{{ route('reports.panel-stock-report') }}?" + params.toString();
    });
    render();
})();
</script>
@endsection
