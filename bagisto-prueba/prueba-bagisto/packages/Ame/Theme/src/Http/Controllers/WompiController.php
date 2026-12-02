<?php

/*
 * AMÉ SHOW ROOM · WompiController
 *
 * Tres responsabilidades:
 *   pay()               → crea la orden, genera firma de integridad, muestra widget Wompi.
 *   returnFromWompi()   → verifica transacción con API Wompi, actualiza orden.
 *   webhook()           → recibe eventos Wompi (firma con events_key).
 *
 * NUNCA exponer private_key ni integrity_key al frontend.
 */

namespace Ame\Theme\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;

class WompiController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Página de pago con widget Wompi
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Muestra la página de pago con el widget Wompi.
     *
     * Bagisto redirige aquí ANTES de crear la orden (el carrito sigue activo).
     * Este método crea la orden, desactiva el carrito y muestra el widget.
     */
    public function pay(Request $request)
    {
        $cart = Cart::getCart();

        // ── Crear la orden si el carrito está activo ──────────────────────────
        if ($cart && $cart->items->count() > 0) {
            try {
                $data  = (new OrderResource($cart))->jsonSerialize();
                $order = $this->orderRepository->create($data);

                Cart::deActivateCart();

                session([
                    'wompi_order_id' => $order->id,
                    'wompi_reference' => null,   // se generará abajo
                ]);
            } catch (\Throwable $e) {
                Log::error('Wompi: error creando orden', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                return redirect()->route('shop.checkout.cart.index')
                    ->with('error', 'Error al procesar la orden. Intenta de nuevo.');
            }

        } elseif (session()->has('wompi_order_id')) {
            // Recarga de la página: la orden ya existe, solo recuperarla
            $order = $this->orderRepository->find(session('wompi_order_id'));

            if (! $order) {
                return redirect()->route('shop.checkout.cart.index');
            }
        } else {
            return redirect()->route('shop.checkout.cart.index')
                ->with('error', 'No hay orden pendiente de pago.');
        }

        // ── Generar (o reutilizar) referencia para esta sesión de pago ─────────
        // Referencia única por intento: AME-{orderId}-{timestamp}
        if (! session('wompi_reference')) {
            $reference = 'AME-' . $order->id . '-' . time();
            session(['wompi_reference' => $reference]);
        } else {
            $reference = session('wompi_reference');
        }

        // ── Firma de integridad SHA256 (server-side, nunca exponer integrity_key) ─
        $amountInCents = (int) round($order->grand_total * 100);
        $currency      = 'COP';
        $integrityKey  = config('wompi.integrity_key');
        $integrityHash = hash('sha256', $reference . $amountInCents . $currency . $integrityKey);

        return view('ame::wompi.pay', [
            'order'         => $order,
            'publicKey'     => config('wompi.public_key'),
            'reference'     => $reference,
            'amountInCents' => $amountInCents,
            'currency'      => $currency,
            'integrityHash' => $integrityHash,
            'redirectUrl'   => route('ame.wompi.return'),
            'widgetUrl'     => config('wompi.widget_url'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. Retorno desde Wompi después del pago
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Wompi redirige aquí con ?id=TRANSACTION_ID al finalizar el pago.
     * Verifica el estado vía API y actualiza la orden.
     */
    public function returnFromWompi(Request $request)
    {
        $transactionId = $request->get('id');

        if (! $transactionId) {
            return redirect()->route('shop.checkout.cart.index')
                ->with('error', 'No se recibió el ID de transacción de Wompi.');
        }

        // ── Verificar transacción con API Wompi (usa private_key, server-side) ──
        $apiBase  = config('wompi.sandbox')
            ? config('wompi.api_url.sandbox')
            : config('wompi.api_url.production');

        $response = Http::withToken(config('wompi.private_key'))
            ->get("{$apiBase}/transactions/{$transactionId}");

        if (! $response->successful()) {
            Log::error('Wompi: error verificando transacción', [
                'transaction_id' => $transactionId,
                'http_status'    => $response->status(),
                'body'           => $response->body(),
            ]);

            return redirect()->route('shop.checkout.cart.index')
                ->with('error', 'No pudimos verificar el pago. Contacta soporte.');
        }

        $transaction = $response->json('data');
        $status      = $transaction['status'] ?? 'UNKNOWN';

        $orderId = session('wompi_order_id');
        $order   = $orderId ? $this->orderRepository->find($orderId) : null;

        if (! $order) {
            Log::warning('Wompi: orden no encontrada en sesión', [
                'transaction_id' => $transactionId,
                'session_order'  => $orderId,
            ]);

            return redirect()->route('shop.checkout.cart.index')
                ->with('error', 'No encontramos tu orden. Contacta soporte con el ID: ' . $transactionId);
        }

        // ── Pago aprobado ─────────────────────────────────────────────────────
        if ($status === 'APPROVED') {
            $this->orderRepository->update(['status' => 'processing'], $order->id);

            Log::info('Wompi: pago aprobado', [
                'order_id'       => $order->id,
                'transaction_id' => $transactionId,
            ]);

            session()->forget(['wompi_order_id', 'wompi_reference']);
            session()->flash('order_id', $order->id);

            return redirect()->route('shop.checkout.onepage.success');
        }

        // ── Pago rechazado / cancelado / error ────────────────────────────────
        $messages = [
            'DECLINED' => 'El pago fue rechazado. Intenta con otro medio de pago.',
            'VOIDED'   => 'El pago fue cancelado.',
            'ERROR'    => 'Ocurrió un error en el pago. Intenta nuevamente.',
        ];

        $message = $messages[$status] ?? "El pago no fue aprobado (estado: {$status}).";

        Log::warning('Wompi: pago no aprobado', [
            'order_id'       => $order->id,
            'transaction_id' => $transactionId,
            'status'         => $status,
        ]);

        return redirect()->route('shop.checkout.cart.index')
            ->with('error', $message);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. Webhook de eventos Wompi
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Recibe eventos asíncronos de Wompi (POST, excluido de CSRF).
     *
     * Verificación: SHA256(body . events_key) debe coincidir con
     * el header X-Event-Checksum que envía Wompi.
     */
    public function webhook(Request $request)
    {
        $signature = $request->header('x-event-checksum') ?? '';
        $payload   = $request->getContent();
        $eventsKey = config('wompi.events_key');

        $expected = hash('sha256', $payload . $eventsKey);

        if (! hash_equals($expected, $signature)) {
            Log::warning('Wompi webhook: firma inválida', [
                'ip'       => $request->ip(),
                'expected' => substr($expected, 0, 8) . '…',
                'received' => substr($signature, 0, 8) . '…',
            ]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = $request->json()->all();
        $type  = $event['event'] ?? 'unknown';

        Log::info("Wompi webhook recibido: {$type}", [
            'data' => $event['data'] ?? [],
        ]);

        // Procesamiento adicional por tipo de evento (futuras versiones):
        // 'transaction.updated' → re-verificar y actualizar orden si es necesario

        return response()->json(['received' => true]);
    }
}
