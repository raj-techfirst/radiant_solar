<table class="table table-hover table-bordered mb-0">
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
        @forelse (($panelStockSummary ?? collect()) as $index => $row)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $row['company'] }} ({{ $row['type'] }}) ({{ rtrim(rtrim(number_format($row['watt'], 2), '0'), '.') }})</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['receipt_qty'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['receipt_kw'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['issue_qty'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['issue_kw'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['return_qty'] + $row['adjustment_qty'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['return_kw'] + $row['adjustment_kw'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['stock_qty'], 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($row['stock_kw'], 2), '0'), '.') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center py-2">No panel stock data found.</td>
            </tr>
        @endforelse
    </tbody>
    @if (($panelStockSummary ?? collect())->count() > 0)
        <tfoot>
            <tr class="fw-bold">
                <td colspan="2" class="text-end">TOTAL</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('receipt_qty'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('receipt_kw'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('issue_qty'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('issue_kw'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('return_qty') + $panelStockSummary->sum('adjustment_qty'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('return_kw') + $panelStockSummary->sum('adjustment_kw'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('stock_qty'), 2), '0'), '.') }}</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($panelStockSummary->sum('stock_kw'), 2), '0'), '.') }}</td>
            </tr>
        </tfoot>
    @endif
</table>
