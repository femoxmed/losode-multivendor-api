<h2>Order confirmation</h2>
<p>Thank you for your order.</p>
<ul>
  <li>Order ID: {{ $order->id }}</li>
  <li>Product ID: {{ $order->product_id }}</li>
  <li>Quantity: {{ $order->quantity }}</li>
  <li>Total: {{ $order->total_price }}</li>
</ul>
