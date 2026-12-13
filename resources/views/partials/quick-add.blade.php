{{-- Botón rápido "Agregar al carrito". Variables: $product, $cycle (string). --}}
<form action="{{ route('cart.add') }}" method="POST" data-cart-form class="d-inline">
    @csrf
    <input type="hidden" name="kind" value="product">
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <input type="hidden" name="cycle" value="{{ $cycle }}">
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i>Agregar</button>
</form>
