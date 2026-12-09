@extends('layouts.app')
@section('title', 'Panel Stock Summary Report')
@section('content')
<div class="row">
    <div class="col-12 mt-2">
        <div class="card p-1">
            <div class="row">
                <div class="col-12">
                    <h3>Filter</h3>
                </div>
                <div class="col-sm-12 col-md-6 col-lg-4 pe-50 custom-input-group">
                    <label class="form-label" for="panel_id">Panel</label>
                    <select class="form-select select2" name="panel_id" id="panel_id">
                        <option value="">-- All --</option>
                        @foreach (($panelOptions ?? collect()) as $panel)
                            <option value="{{ $panel['id'] }}" {{ (string) ($panelId ?? '') === (string) $panel['id'] ? 'selected' : '' }}>{{ $panel['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-12 col-md-3 col-lg-2 ps-50 pe-50 custom-input-group">
                    <label class="form-label" for="panel_watt_id">Panel Watt</label>
                    <select class="form-select select2" name="panel_watt_id" id="panel_watt_id">
                        <option value="">-- All --</option>
                        @foreach (($panelWattOptions ?? collect()) as $watt)
                            <option value="{{ $watt['id'] }}" {{ (string) ($panelWattId ?? '') === (string) $watt['id'] ? 'selected' : '' }}>{{ $watt['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-12 col-md-3 col-lg-2 ps-50 pe-50 custom-input-group">
                    <label class="form-label" for="panel_type">Panel Type</label>
                    <select class="form-select select2" name="panel_type" id="panel_type">
                        <option value="">-- All --</option>
                        @foreach (($panelTypeOptions ?? collect()) as $type)
                            <option value="{{ $type }}" {{ (string) ($panelType ?? '') === (string) $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-12 col-md-4 col-lg-2 ps-50 pe-50 custom-input-group">
                    <label class="form-label" for="panel_start_date">From Date</label>
                    <input type="text" class="form-control" name="start_date" id="panel_start_date" value="{{ $startDate ?? '' }}" placeholder="dd-mm-yyyy">
                </div>
                <div class="col-sm-12 col-md-4 col-lg-2 ps-50 custom-input-group">
                    <label class="form-label" for="panel_end_date">To Date</label>
                    <input type="text" class="form-control" name="end_date" id="panel_end_date" value="{{ $endDate ?? '' }}" placeholder="dd-mm-yyyy">
                </div>
                <div class="col-sm-12 col-md-4 col-lg-12 custom-input-group pt-1">
                    <div class="d-flex justify-content-end">
                        <button class="btn btn-gradient-primary btn-sm filter" type="button" data-bs-toggle="tooltip" data-placement="top" title="Click to Filter">
                            <i data-feather='search'></i>
                        </button>
                        <button class="btn btn-gradient-danger btn-sm reset ms-50" type="reset" data-bs-toggle="tooltip" data-placement="top" title="Click to Reset Filter">
                            <i data-feather='x'></i>
                        </button>
                        <button data-type="excel" class="btn btn-gradient-success btn-sm download ms-50" type="button" data-bs-toggle="tooltip" data-placement="top" title="Click to Download Excel">
                            <i data-feather='download'></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card p-1">
            <div class="table-responsive">
                <table id="table" class="datatables-basic table table-hover">
                    <thead>
                        <tr>
                            <th rowspan="2" class="align-middle">#</th>
                            <th rowspan="2" class="align-middle">Panel</th>
                            <th colspan="2" class="text-center">Goods Receipt</th>
                            <th colspan="2" class="text-center">Goods Issue</th>
                            <th colspan="2" class="text-center">Return / Adjustment</th>
                            <th colspan="2" class="text-center">Available Stock</th>
                        </tr>
                        <tr>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Kw</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Kw</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Kw</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Kw</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <th colspan="2" class="text-end">TOTAL</th>
                            <th class="text-center" id="total_receipt_qty">0</th>
                            <th class="text-center" id="total_receipt_kw">0</th>
                            <th class="text-center" id="total_issue_qty">0</th>
                            <th class="text-center" id="total_issue_kw">0</th>
                            <th class="text-center" id="total_return_adj_qty">0</th>
                            <th class="text-center" id="total_return_adj_kw">0</th>
                            <th class="text-center" id="total_stock_qty">0</th>
                            <th class="text-center" id="total_stock_kw">0</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('pagescript')
<script type="text/javascript">
    'use strict';
    const URL = "{{ route('reports.panel-stock-summary') }}";
    var table = '';

    function formatStockNumber(val) {
        var num = parseFloat(val || 0);
        if (Object.is(num, -0)) {
            num = 0;
        }
        return num.toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    $(function() {
        if ($.fn.select2) {
            $('#panel_id, #panel_watt_id, #panel_type').each(function() {
                if (!$(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2();
                }
            });
        }
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#panel_start_date', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y' });
            flatpickr('#panel_end_date', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y' });
        }

        table = $('#table').DataTable({
            ajax: {
                url: URL,
                data: function(d) {
                    d.panel_id = $('#panel_id').val();
                    d.panel_watt_id = $('#panel_watt_id').val();
                    d.panel_type = $('#panel_type').val();
                    d.start_date = $('#panel_start_date').val();
                    d.end_date = $('#panel_end_date').val();
                }
            },
            processing: true,
            serverSide: true,
            fixedHeader: false,
            scroll: false,
            order: [],
            aLengthMenu: [
                [20, -1],
                [20, "All"],
            ],
            columns: [
                {
                    data: 'panel_id',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'panel',
                    name: 'panel'
                },
                {
                    data: 'receipt_qty',
                    name: 'receipt_qty',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'receipt_kw',
                    name: 'receipt_kw',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'issue_qty',
                    name: 'issue_qty',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'issue_kw',
                    name: 'issue_kw',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'return_adj_qty',
                    name: 'return_adj_qty',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'return_adj_kw',
                    name: 'return_adj_kw',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'stock_qty',
                    name: 'stock_qty',
                    className: 'text-center',
                    render: formatStockNumber
                },
                {
                    data: 'stock_kw',
                    name: 'stock_kw',
                    className: 'text-center',
                    render: formatStockNumber
                }
            ],
            footerCallback: function() {
                var api = this.api();
                var json = api.ajax.json();
                var totals = (json && json.totals) ? json.totals : {};
                $('#total_receipt_qty').text(totals.receipt_qty ?? '0');
                $('#total_receipt_kw').text(totals.receipt_kw ?? '0');
                $('#total_issue_qty').text(totals.issue_qty ?? '0');
                $('#total_issue_kw').text(totals.issue_kw ?? '0');
                $('#total_return_adj_qty').text(totals.return_adj_qty ?? '0');
                $('#total_return_adj_kw').text(totals.return_adj_kw ?? '0');
                $('#total_stock_qty').text(totals.stock_qty ?? '0');
                $('#total_stock_kw').text(totals.stock_kw ?? '0');
                $(api.table().footer()).toggle(!!(json && json.recordsFiltered > 0));
            },
            initComplete: function() {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function(tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }
        });
    });

    $(document).on('click', '.filter', function() {
        table.draw();
    });

    $(document).on('click', '.download', function() {
        $.ajax({
            url: URL,
            type: 'GET',
            data: {
                download: 'excel',
                panel_id: $('#panel_id').val(),
                panel_watt_id: $('#panel_watt_id').val(),
                panel_type: $('#panel_type').val(),
                start_date: $('#panel_start_date').val(),
                end_date: $('#panel_end_date').val(),
                search: {
                    value: table ? table.search() : ''
                }
            },
            cache: false,
            xhr: function() {
                var xhr = new XMLHttpRequest();
                xhr.onreadystatechange = function() {
                    if (xhr.readyState == 2) {
                        if (xhr.status == 200) {
                            xhr.responseType = "blob";
                        } else {
                            xhr.responseType = "text";
                        }
                    }
                };
                return xhr;
            },
            success: function(data) {
                var blob = new Blob([data], {
                    type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                });
                var fileName = 'panel-stock-summary.xlsx';
                var isIE = false || !!document.documentMode;
                if (isIE) {
                    window.navigator.msSaveBlob(blob, fileName);
                } else {
                    var url = window.URL || window.webkitURL;
                    var link = url.createObjectURL(blob);
                    var a = $("<a />");
                    a.attr("download", fileName);
                    a.attr("href", link);
                    $("body").append(a);
                    a[0].click();
                    $("body").remove(a);
                    url.revokeObjectURL(link);
                }
            },
            error: function() {
                toastr.error('Failed to export panel stock summary.', 'Error');
            }
        });
    });

    $(document).on('click', '.reset', function() {
        $('#panel_id').val('').trigger('change');
        $('#panel_watt_id').val('').trigger('change');
        $('#panel_type').val('').trigger('change');
        $('#panel_start_date').val('');
        $('#panel_end_date').val('');
        if ($('#panel_start_date')[0]._flatpickr) { $('#panel_start_date')[0]._flatpickr.clear(); }
        if ($('#panel_end_date')[0]._flatpickr) { $('#panel_end_date')[0]._flatpickr.clear(); }
        table.draw();
    });
</script>
@endsection
