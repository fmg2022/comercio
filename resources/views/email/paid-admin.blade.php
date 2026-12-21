<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nueva orden pagada</title>
</head>

<body style="margin:0; padding:24px; background:#f3f4f6; font-family:Arial,sans-serif; color:#374151;">
  <div style="max-width:600px; margin:auto; padding:30px; background:#fff; border-radius:8px;">
    <h2 style="color:#15803d;">¡Nueva orden pagada!</h2>

    <p>Se confirmó correctamente el pago de una orden. El pedido está listo para comenzar su preparación.</p>

    <h3>Información de la orden</h3>
    <p><strong>Número:</strong> #{{ $order->id }}</p>
    <p><strong>Cliente:</strong> {{ $order->user->name }} {{ $order->user->surname }}</p>
    <p><strong>Fecha:</strong> {{ $order->created_at->format('d/m/Y H:i') }}</p>
    <p><strong>Total:</strong> ${{ number_format($order->total, 2, ',', '.') }}</p>

    <h3>Método de entrega</h3>

    @if ($order->delivery_method === 'shipping')
      <p><strong>Envío a domicilio</strong></p>
      <p><strong>Dirección:</strong> {{ $order->shipping->address->street ?? 'No especificada' }}</p>
      <p><strong>Localidad:</strong> {{ $order->shipping->address->locality ?? 'No especificada' }}</p>
      <p>Prepará los productos para su posterior despacho al domicilio del cliente.</p>
    @else
      <p><strong>Retiro en el local</strong></p>
      <p>El cliente retirará personalmente su pedido en el local.</p>
      <p>Prepará los productos y dejalos listos para su entrega en el mostrador.</p>
    @endif

    <p><strong>Estado del pago:</strong> <span style="color:#15803d;">Pagado</span></p>
    <p><strong>Estado de la orden:</strong> Pagado</p>

    <div style="margin:30px 0; text-align:center;">
      <a href="{{ route('orders.show', $order->id) }}"
        style="display:inline-block; padding:13px 24px; background:#0284c7; color:#fff; text-decoration:none; border-radius:6px;">
        Ver orden y comenzar preparación
      </a>
    </div>

    <hr style="border:0; border-top:1px solid #e5e7eb;">
    <p style="color:#6b7280; font-size:12px;">
      Este es un mensaje automático del sistema. Por favor, no respondas a este correo.
    </p>
  </div>
</body>

</html>
