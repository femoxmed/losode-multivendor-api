@if($isOutOfStock)
<h2>⚠️ PRODUCT SOLD OUT</h2>
<p>Your product has sold out completely! All stock is gone.</p>
@else
<h2>Low stock alert</h2>
<p>Your product requires attention.</p>
@endif
<ul>
  <li>Product ID: {{ $product->id }}</li>
  <li>Name: {{ $product->name }}</li>
  <li>Current stock: {{ $product->stock_quantity }}</li>
</ul>
