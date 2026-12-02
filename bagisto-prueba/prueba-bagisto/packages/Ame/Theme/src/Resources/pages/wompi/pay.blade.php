<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagar con Wompi — AMÉ SHOW ROOM</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f5f4f2;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100dvh;
            padding: 1.5rem;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 2.5rem 2rem;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 6px 32px rgba(0,0,0,.08);
            text-align: center;
        }

        .logo {
            font-size: 1.3rem;
            font-weight: 900;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #111;
            margin-bottom: 2rem;
        }

        .label {
            font-size: .8rem;
            color: #888;
            text-transform: uppercase;
            letter-spacing: .06em;
            margin-bottom: .4rem;
        }

        .amount {
            font-size: 2.4rem;
            font-weight: 800;
            color: #111;
            line-height: 1;
            margin-bottom: .5rem;
        }

        .order-info {
            font-size: .8rem;
            color: #aaa;
            margin-bottom: 2rem;
        }

        .wompi-wrap {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: center;
        }

        .back {
            display: inline-block;
            font-size: .8rem;
            color: #bbb;
            text-decoration: none;
            transition: color .15s;
        }
        .back:hover { color: #555; }

        .secure-note {
            margin-top: 1.5rem;
            font-size: .72rem;
            color: #bbb;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="logo">AMÉ SHOW ROOM</div>

    <div class="label">Total a pagar</div>
    <div class="amount">
        ${{ number_format($amountInCents / 100, 0, ',', '.') }} COP
    </div>
    <div class="order-info">
        Orden #{{ $order->id }} &nbsp;·&nbsp; Ref: {{ $reference }}
    </div>

    {{-- Widget de Wompi Colombia.
         Los atributos data-* son leídos por el script al cargar.
         NUNCA poner private_key ni integrity_key directamente en JS del frontend. --}}
    <div class="wompi-wrap">
        <script
            src="{{ $widgetUrl }}"
            data-render="button"
            data-public-key="{{ $publicKey }}"
            data-currency="{{ $currency }}"
            data-amount-in-cents="{{ $amountInCents }}"
            data-reference="{{ $reference }}"
            data-signature:integrity="{{ $integrityHash }}"
            data-redirect-url="{{ $redirectUrl }}">
        </script>
    </div>

    <a href="{{ route('shop.checkout.cart.index') }}" class="back">
        ← Volver al carrito
    </a>

    <div class="secure-note">
        Pago seguro procesado por Wompi · Nunca compartimos tu información bancaria.
    </div>
</div>

</body>
</html>
