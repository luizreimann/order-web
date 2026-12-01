<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Fatura</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 14mm 18mm;
        }

        html, body, table, th, td, div, h1 {
            font-family: "DejaVu Sans", sans-serif;
            color: #222;
        }

        body {
            font-size: 11px;
            line-height: 1.35;
        }

        h1 {
            font-size: 20px;
            font-weight: bold;
            margin: 14px 0 12px;
        }

        table.store {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        table.store td {
            vertical-align: top;
            padding: 0;
        }

        table.store td.logo {
            width: 50%;
        }

        table.store td.right {
            width: 50%;
            text-align: right;
        }

        img.logo {
            display: block;
            height: 48px;
            margin: 0;
        }

        .store-name {
            font-size: 14px;
            font-weight: bold;
        }

        table.parties {
            width: 100%;
            margin-bottom: 14px;
        }

        table.parties td {
            vertical-align: top;
            width: 50%;
        }

        table.parties td.right {
            text-align: right;
        }

        table.items {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            page-break-inside: auto;
        }

        table.items thead {
            display: table-header-group;
        }

        table.items tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        table.items th,
        table.items td {
            border-bottom: 1px solid #ccc;
            padding: 4px 6px;
            vertical-align: top;
            text-align: left;
        }

        table.items th.right,
        table.items td.right {
            text-align: right;
        }

        .muted {
            color: #555;
        }

        .block {
            margin-top: 12px;
        }

        .totals {
            margin-top: 12px;
        }

        .total {
            font-weight: bold;
        }

        .footer {
            margin-top: 22px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <table class="store">
        <tr>
            @if ($logo !== null)
                <td class="logo">
                    <img class="logo" src="{{ $logo }}" alt="">
                </td>
            @endif
            <td @if ($logo !== null) class="right" @endif>
                <div class="store-name">{{ $storeName }}</div>
                @if ($document !== null)
                    <div>{{ $document }}</div>
                @endif
                @foreach ($storeAddressLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </td>
        </tr>
    </table>

    <h1>Fatura</h1>

    <table class="parties">
        <tr>
            <td>
                @if ($customerName !== null)
                    <div>{{ $customerName }}</div>
                @endif
                @if ($customerPhone !== null)
                    <div>{{ $customerPhone }}</div>
                @endif
                @foreach ($customerAddressLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </td>
            <td class="right">
                <div>Número do pedido {{ $number }}</div>
                <div>Data do Pedido {{ $orderedOn }}</div>
                @if ($paymentLabel !== null)
                    <div>Método de pagamento {{ $paymentLabel }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produto</th>
                <th class="right">Quantidade</th>
                <th class="right">Preço</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>
                        <div>{{ $item['name'] }}</div>
                        @if ($item['notes'] !== null)
                            <div class="muted">{{ $item['notes'] }}</div>
                        @endif
                    </td>
                    <td class="right">{{ $item['quantity'] }}</td>
                    <td class="right">{{ $item['price'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($notes !== null)
        <div class="block">
            <div>Observações</div>
            <div>{{ $notes }}</div>
        </div>
    @endif

    <div class="totals">
        <div>Subtotal {{ $subtotal }}</div>
        @if ($discountLabel !== null)
            <div>{{ $discountLabel }} {{ $discountAmount }}</div>
        @endif
        @if ($feeLabel !== null)
            <div>{{ $feeLabel }} {{ $feeAmount }}</div>
        @endif
        <div class="total">Total {{ $total }}</div>
    </div>

    @if ($fulfillmentLabel !== null)
        <div class="block">Tipo de entrega {{ $fulfillmentLabel }}</div>
    @endif

    @if ($scheduledTitle !== null)
        <div>{{ $scheduledTitle }} {{ $scheduledValue }}</div>
    @endif

    @if ($footer !== null)
        <div class="footer">{{ $footer }}</div>
    @endif
</body>
</html>
