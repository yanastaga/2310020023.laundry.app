<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { width: 58mm; margin: 0 auto; padding: 2mm; color: #000; font-family: 'Courier New', Courier, monospace; font-size: 10px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .rule { margin: 5px 0; border-top: 1px dashed #000; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .actions { margin: 8px 0; text-align: center; }
        .actions button { padding: 5px 10px; font: inherit; }
        @media print {
            body { width: 58mm; margin: 0; padding: 0; }
            .actions { display: none; }
            @page { size: 58mm auto; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Cetak nota</button></div>
    <div class="center"><div class="bold">{{ $order->branch->name }}</div><div>{{ $order->branch->address }}</div><div>Telp: {{ $order->branch->phone }}</div></div>
    <div class="rule"></div>
    <table>
        <tr><td>Nota</td><td class="right">{{ $order->order_number }}</td></tr>
        <tr><td>Tanggal</td><td class="right">{{ $order->received_at->format('d-m-Y H:i') }}</td></tr>
        <tr><td>Pelanggan</td><td class="right">{{ $order->customer->name }}</td></tr>
        <tr><td>Telepon</td><td class="right">{{ $order->customer->phone }}</td></tr>
        <tr><td>Kasir</td><td class="right">{{ $order->createdBy?->name ?? '-' }}</td></tr>
    </table>
    <div class="rule"></div>
    <table>
        @foreach ($order->items as $item)
            <tr><td colspan="2" class="bold">{{ $item->service_name_snapshot }}</td></tr>
            <tr><td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td class="right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td></tr>
            @if ($item->item_notes)<tr><td colspan="2">Catatan: {{ $item->item_notes }}</td></tr>@endif
        @endforeach
    </table>
    <div class="rule"></div>
    <table><tr><td>Subtotal</td><td class="right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td></tr><tr class="bold"><td>TOTAL</td><td class="right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td></tr></table>
    <div class="rule"></div>
    <div>Estimasi selesai:<br><span class="bold">{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
    @if ($order->notes)<div class="rule"></div><div>Catatan: {{ $order->notes }}</div>@endif
    <div class="rule"></div>
    <div class="center">Simpan nota ini sebagai bukti pengambilan.<br>Terima kasih.</div>
</body>
</html>
