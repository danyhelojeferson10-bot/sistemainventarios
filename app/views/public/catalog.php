<?php $title = 'Catálogo de Productos'; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<?php
// Aplanar productos para mostrar todos juntos (sin agrupar por categoría)
$allProducts = [];
foreach ($productsByCategory as $products) {
    foreach ($products as $product) {
        $allProducts[] = $product;
    }
}
?>

<div class="container-fluid p-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4 text-center">Catálogo de Productos</h1>
            
            <!-- Filtros -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="<?= url('/catalogo') ?>" class="d-flex" id="filterForm">
                        <input type="text" name="search" id="searchInput" class="form-control me-2"
                               placeholder="Buscar por código o nombre..."
                               value="<?= Security::escape($_GET['search'] ?? '') ?>"
                               autocomplete="off">
                        <select name="categoria" id="categorySelect" class="form-select me-2">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id_categoria'] ?>"
                                        <?= (($_GET['categoria'] ?? '') == $category['id_categoria']) ? 'selected' : '' ?>>
                                    <?= Security::escape($category['nombre_categoria']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                    </form>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-outline-primary" id="openCartBtn">
                        <i class="bi bi-cart"></i> Ver Carrito <span class="badge bg-primary" id="cartCount">0</span>
                    </button>
                </div>
            </div>
            
            <!-- Contenido -->
<?php if (empty($allProducts)): ?>
    <div class="text-center py-5">
        <i class="bi bi-box-seam" style="font-size: 4rem; color: #ccc;"></i>
        <h3 class="mt-3 text-muted">No hay productos disponibles</h3>
        <p class="text-muted">No se encontraron productos que coincidan con los filtros seleccionados.</p>
    </div>
<?php else: ?>
    <?php 
    // Instanciar el modelo UNA SOLA VEZ (mejor rendimiento)
    $productModel = new Product();
    ?>
    <div class="products-grid">
        <div class="row g-3">
            <?php foreach ($allProducts as $product): 
                // Obtener URL de imagen
                $imageUrl = $productModel->getImageUrl($product);
                $hasImage = !empty($product['imagen_principal']);
            ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-4">
                    <div class="card product-card h-100">
                        <?php if ($hasImage): ?>
                            <img src="<?= $imageUrl ?>" 
                                 class="card-img-top" 
                                 alt="<?= Security::escape($product['nombre']) ?>" 
                                 style="height: 200px; object-fit: cover;"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='<?= url('/assets/images/no-image.png') ?>'; console.error('Error cargando imagen:', '<?= $imageUrl ?>');">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                 style="height: 200px;">
                                <i class="bi bi-image" style="font-size: 3rem; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= Security::escape($product['nombre']) ?></h5>
                            
                            <div class="product-info mb-3 flex-grow-1">
                                <p class="card-text mb-1">
                                    <strong>Código:</strong> 
                                    <code><?= Security::escape($product['codigo']) ?></code>
                                </p>
                                
                                <?php if (!empty($product['descripcion'])): ?>
                                    <p class="card-text small text-truncate" title="<?= Security::escape($product['descripcion']) ?>">
                                        <?= Security::escape($product['descripcion']) ?>
                                    </p>
                                <?php endif; ?>
                                
                                <p class="card-text">
                                    <span class="badge bg-<?= $product['stock'] > 10 ? 'success' : ($product['stock'] > 0 ? 'warning' : 'danger') ?>">
                                        <i class="bi bi-box"></i> <?= $product['stock'] ?> disponibles
                                    </span>
                                </p>
                            </div>
                            
                            <div class="product-actions mt-auto">
                                <div class="input-group">
                                    <input type="number" 
                                           id="cantidad-<?= Security::escape($product['codigo']) ?>" 
                                           class="form-control cantidad-input" 
                                           value="1" 
                                           min="1" 
                                           max="<?= $product['stock'] ?>"
                                           data-max="<?= $product['stock'] ?>">
                                    <button class="btn btn-primary add-to-cart" 
                                            data-codigo="<?= Security::escape($product['codigo']) ?>"
                                            data-nombre="<?= Security::escape($product['nombre']) ?>"
                                            data-stock="<?= $product['stock'] ?>"
                                            <?= $product['stock'] <= 0 ? 'disabled' : '' ?>>
                                        <i class="bi bi-cart-plus"></i>
                                        <?= $product['stock'] > 0 ? 'Agregar' : 'Sin stock' ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Cart Sidebar -->
<div class="cart-sidebar" id="cartSidebar">
    <div class="cart-header">
        <h5 class="mb-0">
            <i class="bi bi-cart"></i> Mi Carrito
        </h5>
        <button type="button" class="cart-close" id="cartClose">
            <i class="bi bi-x"></i>
        </button>
    </div>
    
    <div class="cart-content p-3">
        <div id="cartItems">
            <!-- Los items se cargarán aquí via JavaScript -->
        </div>
        
        <div class="cart-actions mt-3">
            <div id="cartSummary" class="mb-3">
                <div class="d-flex justify-content-between">
                    <strong>Total items: <span id="cartItemCount">0</span></strong>
                </div>
            </div>
            
            <div class="d-grid gap-2">
                <a href="<?= url('/cotizar') ?>" class="btn btn-success" id="quotateBtn" style="display: none;">
                    <i class="bi bi-whatsapp"></i> Solicitar Cotización
                </a>
                <button class="btn btn-outline-danger" id="clearCartBtn" style="display: none;">
                    <i class="bi bi-trash"></i> Vaciar Carrito
                </button>
            </div>
        </div>
        
        <div id="emptyCart" class="empty-cart">
            <i class="bi bi-cart-x"></i>
            <p>Tu carrito está vacío</p>
            <small class="text-muted">Agrega productos para solicitar una cotización</small>
        </div>
    </div>
</div>

<!-- Cart Overlay -->
<div class="cart-overlay" id="cartOverlay"></div>

<script>
// Evitar declaración duplicada de BASE_URL
if (typeof BASE_URL === 'undefined') {
    const BASE_URL = '<?= rtrim(url(''), '/') ?>';
}
const CSRF_TOKEN = '<?= csrf_token() ?>';

// --- ABRIR/CERRAR SIDEBAR ---
function openCartSidebar() {
    const cartSidebar = document.getElementById('cartSidebar');
    const cartOverlay = document.getElementById('cartOverlay');
    if (cartSidebar && cartOverlay) {
        cartSidebar.classList.add('show');
        cartOverlay.classList.add('show');
        updateCart();
    }
}
function closeCartSidebar() {
    const cartSidebar = document.getElementById('cartSidebar');
    const cartOverlay = document.getElementById('cartOverlay');
    if (cartSidebar && cartOverlay) {
        cartSidebar.classList.remove('show');
        cartOverlay.classList.remove('show');
    }
}

// --- RENDERIZADO ---
function updateCart() {
    console.log('Cargando carrito desde:', BASE_URL + '/get-cart');
    fetch(BASE_URL + '/get-cart')
        .then(res => {
            console.log('Respuesta de /get-cart:', res.status, res.statusText);
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: ${res.statusText}`);
            }
            return res.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Respuesta no es JSON:', text);
                    throw new Error('Respuesta no es JSON válida');
                }
            });
        })
        .then(data => {
            console.log('Datos del carrito:', data);
            if (data.success) {
                const cartItems = document.getElementById('cartItems');
                const cartItemCount = document.getElementById('cartItemCount');
                const cartCount = document.getElementById('cartCount');
                const quotateBtn = document.getElementById('quotateBtn');
                const clearCartBtn = document.getElementById('clearCartBtn');
                const emptyCart = document.getElementById('emptyCart');

                if (cartItems) {
                    cartItems.innerHTML = '';
                    if (data.items.length === 0) {
                        emptyCart.style.display = 'block';
                        quotateBtn.style.display = 'none';
                        clearCartBtn.style.display = 'none';
                    } else {
                        emptyCart.style.display = 'none';
                        quotateBtn.style.display = 'block';
                        clearCartBtn.style.display = 'block';
                        data.items.forEach(item => {
                            cartItems.innerHTML += `
                                <div class="cart-item d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6>${escapeHtml(item.nombre)}</h6>
                                        <small>Código: <code>${escapeHtml(item.codigo)}</code></small>
                                        <div class="small">Stock disponible: ${item.stock_disponible}</div>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <input type="number" class="form-control form-control-sm me-2" value="${item.cantidad}" min="1" max="${item.stock_disponible}" data-codigo="${escapeHtml(item.codigo)}" style="width: 60px;">
                                        <button class="btn btn-sm btn-danger remove-item" data-codigo="${escapeHtml(item.codigo)}"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                            `;
                        });
                    }
                    updateCartCount(data.count);
                    addCartListeners();
                } else {
                    console.warn('Element with id "cartItems" not found in the DOM.');
                }
            } else {
                console.error('Error del servidor en /get-cart:', data.error);
            }
        })
        .catch(error => {
            console.error('Error en fetch /get-cart:', error);
        });
}

function updateCartCount(count) {
    const cartCount = document.getElementById('cartCount');
    const cartItemCount = document.getElementById('cartItemCount');
    if (cartCount) cartCount.textContent = count;
    if (cartItemCount) cartItemCount.textContent = count;
}

function escapeHtml(unsafe) {
    if (unsafe === undefined || unsafe === null) return '';
    return String(unsafe)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function addCartListeners() {
    document.querySelectorAll('.cart-item input[type="number"]').forEach(input => {
        input.addEventListener('change', (e) => {
            const codigo = e.target.dataset.codigo;
            const cantidad = parseInt(e.target.value);
            updateCartItem(codigo, cantidad);
        });
    });
    
    document.querySelectorAll('.remove-item').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const codigo = e.target.closest('button').dataset.codigo;
            updateCartItem(codigo, 0);
        });
    });
}

function updateCartItem(codigo, cantidad) {
    console.log('Actualizando carrito:', { codigo, cantidad });
    fetch(BASE_URL + '/update-cart', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-Token': CSRF_TOKEN
        },
        body: `codigo=${encodeURIComponent(codigo)}&cantidad=${cantidad}&_token=${encodeURIComponent(CSRF_TOKEN)}`
    })
    .then(res => {
        console.log('Respuesta de /update-cart:', res.status, res.statusText);
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}: ${res.statusText}`);
        }
        return res.json();
    })
    .then(data => {
        if (data.success) {
            updateCart();
        } else {
            alert(data.error || 'Error al actualizar el carrito');
        }
    })
    .catch(error => {
        console.error('Error al actualizar carrito:', error);
        alert('Error al actualizar el carrito. Intente de nuevo.');
    });
}

// --- EVENT LISTENERS ---
document.addEventListener('click', function(e) {
    const addBtn = e.target.closest('.add-to-cart');
    if (addBtn) {
        e.preventDefault();
        const codigo = addBtn.getAttribute('data-codigo');
        const nombre = addBtn.getAttribute('data-nombre') || '';
        const stock = parseInt(addBtn.getAttribute('data-stock') || '0', 10);

        let cantidadInput = document.getElementById('cantidad-' + codigo);
        if (!cantidadInput) {
            const card = addBtn.closest('.product-card');
            if (card) cantidadInput = card.querySelector('.cantidad-input');
        }

        const cantidad = Math.max(1, parseInt(cantidadInput?.value || '1', 10));

        if (isNaN(cantidad) || cantidad < 1) {
            alert('Ingrese una cantidad válida (>=1)');
            return;
        }

        if (cantidad > stock) {
            alert('Cantidad superior al stock disponible: ' + stock);
            if (cantidadInput) cantidadInput.value = stock;
            return;
        }

        console.log('Agregando producto:', { codigo, cantidad });
        fetch(BASE_URL + '/add-to-cart', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': CSRF_TOKEN
            },
            body: `codigo=${encodeURIComponent(codigo)}&cantidad=${cantidad}&_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
        .then(res => {
            console.log('Respuesta de /add-to-cart:', res.status, res.statusText);
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: ${res.statusText}`);
            }
            return res.json();
        })
        .then(data => {
            console.log('Datos de /add-to-cart:', data);
            if (data.success) {
                updateCartCount(data.cart_count);
                updateCart();
                openCartSidebar();
                alert(data.message);
            } else {
                alert(data.error || 'Error al agregar al carrito');
            }
        })
        .catch(error => {
            console.error('Error al agregar al carrito:', error);
            alert('Error al agregar al carrito. Intente de nuevo.');
        });
        return;
    }

    if (e.target.closest('#openCartBtn')) {
        e.preventDefault();
        openCartSidebar();
        return;
    }

    if (e.target.closest('#cartClose') || e.target.closest('.cart-close')) {
        closeCartSidebar();
        return;
    }

    if (e.target.closest('#clearCartBtn')) {
        if (confirm('¿Seguro que quieres vaciar el carrito?')) {
            fetch(BASE_URL + '/clear-cart', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': CSRF_TOKEN
                },
                body: `_token=${encodeURIComponent(CSRF_TOKEN)}`
            })
            .then(res => {
                console.log('Respuesta de /clear-cart:', res.status, res.statusText);
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                }
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    updateCart();
                } else {
                    alert(data.error || 'Error al vaciar el carrito');
                }
            })
            .catch(error => {
                console.error('Error al vaciar carrito:', error);
                alert('Error al vaciar el carrito. Intente de nuevo.');
            });
        }
        return;
    }

    if (e.target.closest('#cartOverlay')) {
        closeCartSidebar();
        return;
    }
});

if (document.getElementById('cartSidebar')) {
    updateCart();
}

</script>

<!-- Auto-filtrado del catálogo -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    let searchTimeout;
    const searchInput = document.getElementById('searchInput');
    const categorySelect = document.getElementById('categorySelect');
    const filterForm = document.getElementById('filterForm');

    console.log('Auto-filtrado inicializado', {
        searchInput: !!searchInput,
        categorySelect: !!categorySelect,
        filterForm: !!filterForm
    });

    // Auto-submit cuando se escribe en el campo de búsqueda (con delay de 800ms)
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            console.log('Input detectado:', e.target.value);
            clearTimeout(searchTimeout);

            const searchValue = e.target.value.trim();

            searchTimeout = setTimeout(function() {
                console.log('Auto-submit ejecutándose...', searchValue);
                // Auto-submit si hay texto (mínimo 2 caracteres para evitar requests innecesarios)
                if (searchValue.length >= 2) {
                    console.log('Enviando formulario...');
                    filterForm.submit();
                }
                // Si se borró el texto y había filtro antes, limpiar
                else if (searchValue.length === 0 && '<?= $_GET['search'] ?? '' ?>' !== '') {
                    console.log('Limpiando filtro...');
                    filterForm.submit();
                }
            }, 800); // Espera 800ms después de que el usuario deja de escribir
        });
        console.log('Event listener agregado al input');
    }

    // Auto-submit cuando cambia la categoría
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            console.log('Categoría cambiada:', this.value);
            filterForm.submit();
        });
        console.log('Event listener agregado al select');
    }
});
</script>

<style>
.products-grid {
    display: block !important;
}
</style>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>