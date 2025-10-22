<?php $title = CONFIG['app']['company']['name']; ?>
<?php include APP_PATH . '/views/layouts/header.php'; ?>

<!-- Hero Section -->
<section class="bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-3"><?= CONFIG['app']['company']['name'] ?></h1>
                <p class="lead mb-4"><?= CONFIG['app']['company']['slogan'] ?></p>
                <p class="mb-4"><?= CONFIG['app']['company']['description'] ?></p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="<?= url('/catalogo') ?>" class="btn btn-light btn-lg">
                        <i class="bi bi-box-seam me-2"></i>Ver Catálogo
                    </a>
                    <a href="#contacto" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-envelope me-2"></i>Contactar
                    </a>
                </div>
            </div>
            <div class="col-lg-6 text-center mt-4 mt-lg-0">
                <i class="bi bi-shop" style="font-size: 15rem; opacity: 0.2;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Características -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">¿Por qué elegirnos?</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-shield-check text-primary" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Calidad Garantizada</h4>
                        <p class="text-muted">Productos de la más alta calidad respaldados por nuestras garantías</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-truck text-primary" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Entrega Rápida</h4>
                        <p class="text-muted">Despacho inmediato y envíos a todo el país</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-headset text-primary" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Atención Personalizada</h4>
                        <p class="text-muted">Asesoría profesional para cada uno de nuestros clientes</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Estadísticas -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-md-4">
                <div class="card border-0 bg-transparent">
                    <div class="card-body">
                        <h2 class="display-4 text-primary fw-bold"><?= $totalProducts ?></h2>
                        <p class="text-muted mb-0">Productos Disponibles</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-transparent">
                    <div class="card-body">
                        <h2 class="display-4 text-primary fw-bold"><?= $categoriesCount ?></h2>
                        <p class="text-muted mb-0">Categorías</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-transparent">
                    <div class="card-body">
                        <h2 class="display-4 text-primary fw-bold">5+</h2>
                        <p class="text-muted mb-0">Años de Experiencia</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contacto y Mapa -->
<section id="contacto" class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Contáctanos</h2>
        <div class="row g-4">
            <!-- Información de Contacto -->
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="card-title mb-4">Información de Contacto</h5>

                        <div class="mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="bi bi-geo-alt-fill text-primary me-2"></i>Dirección
                            </h6>
                            <p class="text-muted ms-4"><?= CONFIG['app']['company']['address'] ?></p>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="bi bi-telephone-fill text-primary me-2"></i>Teléfono
                            </h6>
                            <p class="text-muted ms-4">
                                <a href="tel:<?= str_replace(' ', '', CONFIG['app']['company']['phone']) ?>" class="text-decoration-none">
                                    <?= CONFIG['app']['company']['phone'] ?>
                                </a>
                            </p>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="bi bi-envelope-fill text-primary me-2"></i>Email
                            </h6>
                            <p class="text-muted ms-4">
                                <a href="mailto:<?= CONFIG['app']['company']['email'] ?>" class="text-decoration-none">
                                    <?= CONFIG['app']['company']['email'] ?>
                                </a>
                            </p>
                        </div>

                        <div class="mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="bi bi-clock-fill text-primary me-2"></i>Horarios
                            </h6>
                            <p class="text-muted ms-4"><?= CONFIG['app']['company']['hours'] ?></p>
                        </div>

                        <hr>

                        <h6 class="fw-bold mb-3">Síguenos</h6>
                        <div class="d-flex gap-3">
                            <a href="<?= CONFIG['app']['company']['social']['facebook'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="<?= CONFIG['app']['company']['social']['instagram'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="https://wa.me/<?= str_replace(['+', ' '], '', CONFIG['app']['company']['social']['whatsapp']) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mapa de Google Maps -->
            <div class="col-lg-8">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div id="map" style="height: 500px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="bg-primary text-white py-5">
    <div class="container text-center">
        <h2 class="mb-4">¿Listo para hacer tu cotización?</h2>
        <p class="lead mb-4">Explora nuestro catálogo y solicita tu cotización personalizada</p>
        <a href="<?= url('/catalogo') ?>" class="btn btn-light btn-lg">
            <i class="bi bi-cart-plus me-2"></i>Ir al Catálogo
        </a>
    </div>
</section>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Mapa Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Coordenadas de la empresa
    const lat = <?= CONFIG['app']['company']['map']['lat'] ?>;
    const lng = <?= CONFIG['app']['company']['map']['lng'] ?>;
    const zoom = <?= CONFIG['app']['company']['map']['zoom'] ?>;

    // Crear el mapa
    const map = L.map('map').setView([lat, lng], zoom);

    // Agregar capa de OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);

    // Agregar marcador
    const marker = L.marker([lat, lng]).addTo(map);

    // Popup con información
    const popupContent = `
        <div style="padding: 5px;">
            <h6 class="fw-bold mb-2"><?= addslashes(CONFIG['app']['company']['name']) ?></h6>
            <p class="mb-1"><small><?= addslashes(CONFIG['app']['company']['address']) ?></small></p>
            <p class="mb-1"><small><i class="bi bi-telephone"></i> <a href="tel:<?= str_replace(' ', '', CONFIG['app']['company']['phone']) ?>"><?= CONFIG['app']['company']['phone'] ?></a></small></p>
            <p class="mb-0"><small><a href="https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}" target="_blank" class="btn btn-sm btn-primary mt-2"><i class="bi bi-map"></i> Cómo llegar</a></small></p>
        </div>
    `;

    marker.bindPopup(popupContent).openPopup();
});
</script>

<style>
.bg-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
}

.btn-outline-light:hover {
    background-color: white;
    color: #667eea;
}

.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}
</style>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
