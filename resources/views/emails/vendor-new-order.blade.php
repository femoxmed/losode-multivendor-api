<h2>New order received</h2>
<p>A new order has been placed for one of your products.</p>
<ul>
  <li>Order ID: {{ $order->id }}</li>
  <li>Product ID: {{ $order->product_id }}</li>
  <li>Quantity: {{ $order->quantity }}</li>
  <li>Total: {{ $order->total_price }}</li>
</ul>
