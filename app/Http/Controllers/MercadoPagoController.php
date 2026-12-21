<?php

namespace App\Http\Controllers;

use App\Mail\{InvoiceMail, OrderPaidAdminMail};
use App\Models\{Cart, Order, OrderState, Payment, PaymentState, Shipping};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\{DB, Log, Mail};
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

class MercadoPagoController extends Controller
{
    public function process(Order $order, Payment $payment, ?Shipping $shipping = null): RedirectResponse
    {
        $iva = floatval(config('commerce.tax_rate', 21)) / 100;
        $items = $order->products->map(function ($product) use ($iva) {
            $finalUnitPrice = ($product->pivot->price - ($product->pivot->discount / $product->pivot->quantity)) * (1 + $iva);
            return [
                'id' => $product->id,
                'title' => $product->name . ' ' . strtoupper($product->brand->name) . ', ' . $product->weight,
                'quantity' => $product->pivot->quantity,
                'unit_price' => (float)$finalUnitPrice,
                'description' => $product->description,
                'currency_id' => config('commerce.mercadopago.currency_id'),
            ];
        });

        $accessToken = config('commerce.mercadopago.access_token');
        MercadoPagoConfig::setAccessToken($accessToken);

        $baseUrl = route('webhook.mercadopago');

        $preferenceData = [
            'items' => $items,
            'payer' => [
                'name' => $order->user->name,
                'surname' => $order->user->surname,
                'email' => $order->user->email,
                'identification' => [
                    'type' => 'DNI',
                    'number' => $order->user->dni,
                ],
            ],
            'back_urls' => [
                'success' => route('checkout.success'),
                'pending' => route('checkout.pending'),
                'failure' => route('checkout.failure'),
            ],
            'auto_return' => 'approved',
            'external_reference' => (string) $payment->id,
            'notification_url' => $baseUrl . '?source_news=webhooks',
        ];

        if ($shipping !== null) {
            $shipping->load('address');

            $preferenceData['shipments'] = [
                'cost' => (float) $shipping->cost,
                'free_shipping' => (float) $shipping->cost === 0.0,
                'receiver_address' => [
                    'zip_code' => $shipping->address->postal_code,
                    'street_name' => $shipping->address->street,
                    'city_name' => $shipping->address->city,
                    'state_name' => $shipping->address->province,
                    'country_name' => 'Argentina',
                ],
            ];
        }

        try {
            $client = new PreferenceClient();
            $preference = $client->create($preferenceData);

            $payment->update([
                'transaction_id' => $preference->id,
                'checkout_url' => $preference->init_point,
            ]);

            return redirect($preference->init_point);
        } catch (MPApiException $e) {
            $responseBody = $e->getApiResponse()->getContent();
            Log::error('Error al crear preferencia MP', [
                'payment_id' => $payment->id,
                'status' => $e->getApiResponse()->getStatusCode(),
                'error' => $e->getMessage(),
                'response' => $responseBody,
            ]);
            $payment->update([
                'provider_state' => 'rejected',
                'payment_state_id' => DB::table('payment_states')->where('slug', 'cancelled')->value('id'),
            ]);

            return back()->with('notification', [
                'message' => 'No se pudo iniciar el pago.',
                'type' => 'error',
            ]);
        }
    }

    public function handleWebhook(Request $request)
    {
        $type = $request->query('type');
        $paymentId = $request->query('data_id');

        if ($type !== 'payment') {
            Log::info('Webhook ignorado: tipo no es payment', ['type' => $type]);
            return response()->json(['status' => 'ignored'], 200);
        }

        if (!$paymentId) {
            Log::warning('Webhook: no se encontró data.id en la URL', ['full_url' => $request->fullUrl()]);
            return response()->json(['error' => 'Missing data.id parameter'], 400);
        }

        $accessToken = config('commerce.mercadopago.access_token');
        MercadoPagoConfig::setAccessToken($accessToken);

        try {
            $paymentClient = new PaymentClient();
            $mpPayment = $paymentClient->get($paymentId);

            if (!$mpPayment) {
                Log::warning("No se encontró información del pago para el ID: {$paymentId}");
                return response()->json(['error' => 'Payment not found'], 404);
            }

            Log::info('Datos del pago:', [
                'payment' => json_decode(json_encode($mpPayment), true),
            ]);
            $payment = Payment::where('id', $mpPayment->external_reference)->first();

            if (!$payment) {
                Log::warning("No se encontró orden local para external_reference: {$mpPayment->external_reference}");
                return response()->json(['error' => 'Order not found'], 404);
            }
            $stateName = match ($mpPayment->status) {
                'approved' => 'approved',
                'rejected' => 'rejected',
                default => 'pending',
            };

            $payment->update([
                'paymentId'               => $mpPayment->collector_id,
                'provider_state'          => $mpPayment->status,
                'paid_at'                 => $mpPayment->status === 'approved' ? $mpPayment->date_approved : null,
                'nro_fee'                 => 1,
                'payment_state_id' => PaymentState::where('slug', $stateName)->value('id'),
            ]);

            if ($mpPayment->status === 'approved') {
                $payment->order->update(['order_state_id' => OrderState::where('slug', 'paid')->value('id')]);
            }

            Log::info("Pago {$paymentId} procesado correctamente. Orden {$payment->order->id} actualizada.");

            return response()->json(['status' => 'ok'], 200);
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            $statusCode = $e->getApiResponse()->getStatusCode();
            $errorContent = $e->getApiResponse()->getContent();

            Log::error("Error de API de Mercado Pago al consultar el pago {$paymentId}.", [
                'status_code' => $statusCode,
                'error_details' => $errorContent,
            ]);
            return response()->json(['error' => 'Error fetching payment'], 500);
        }
    }

    // Rutas para redirecciones de Mercado Pago
    public function success(Request $request): RedirectResponse
    {
        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');
        $payment_id = $request->query('external_reference') ?? $request->query('preference_id');

        if ($paymentId && $payment_id) {
            $payment = Payment::where('paymentId', $paymentId)
                ->orWhere('id', $payment_id)
                ->orWhere('transaction_id', $payment_id)
                ->first();

            if ($payment && $payment->provider_state !== 'approved') {
                $payment->update([
                    'paymentId' => $paymentId,
                    'provider_state' => 'approved',
                    'paid_at' => now(),
                    'payment_state_id' => PaymentState::where('slug', 'approved')->value('id'),
                ]);

                $payment->order->update(['order_state_id' => OrderState::where('slug', 'paid')->value('id')]);
            }

            // Mail::to(auth()->user()->email)->send(new InvoiceMail($payment->order));
            $toAdminOrder = $payment->order;
            $toAdminOrder->loadMissing(['user', 'shipping.address', 'products',]);

            Mail::to('sin.utilidad.comercio@gmail.com')->send(new InvoiceMail($toAdminOrder));
            Mail::to('sin.utilidad.comercio@gmail.com')->send(new OrderPaidAdminMail($toAdminOrder));

            // Limpiar el carrito
            $cart = Cart::where('user_id', $payment->order->user->id)
                ->firstOrFail();
            $cart->products()->detach();

            return redirect()->route('home')->with('notification', [
                'message' => 'La compra se realizó con éxito.',
                'type' => 'success',
            ]);
        }
        return redirect()->route('home')->with('notification', [
            'message' => 'No se encontró el pago.',
            'type' => 'error',
        ]);
    }

    public function failure(Request $request): RedirectResponse
    {
        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');
        $payment_id = $request->query('external_reference') ?? $request->query('preference_id');

        if ($paymentId) {
            $pago = Payment::where('paymentId', $paymentId)
                ->orWhere('id', $payment_id)
                ->orWhere('transaction_id', $payment_id)
                ->first();
            if ($pago && $pago->provider_state !== 'rejected') {
                $pago->update([
                    'paymentId' => $paymentId,
                    'provider_state' => 'rejected',
                    'payment_state_id' => PaymentState::where('slug', 'rejected')->value('id'),
                ]);
                $pago->order->update([
                    'order_state_id' => OrderState::where('slug', 'cancelled')->value('id')
                ]);
            }
        }

        return redirect()->route('home')->with('notification', [
            'message' => 'El pago fue rechazado.',
            'type' => 'error',
        ]);
    }

    public function pending(Request $request): RedirectResponse
    {
        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');
        $payment_id = $request->query('external_reference') ?? $request->query('preference_id');

        if ($paymentId) {
            $pago = Payment::where('paymentId', $paymentId)
                ->orWhere('id', $payment_id)
                ->orWhere('transaction_id', $payment_id)
                ->first();
            if ($pago && $pago->provider_state !== 'pending') {
                $pago->update([
                    'paymentId' => $paymentId,
                    'provider_state' => 'pending'
                ]);
            }
        }

        return redirect()->route('home')->with('notification', [
            'message' => 'El pago está pendiente de acreditación.',
            'type' => 'warning',
        ]);
    }
}
