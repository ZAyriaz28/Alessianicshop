/**
 * ALESSIA_NIC - Tienda pública
 * Filtrado simple de categorías en el grid de productos.
 * (Sin dependencias externas; listo para conectarse a un endpoint
 * PHP/AJAX real que consulte /productos por categoría.)
 */
document.addEventListener('DOMContentLoaded', function () {
    var chips = document.querySelectorAll('.chip-categoria');
    var tarjetas = document.querySelectorAll('[data-categoria]');

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');

            var categoriaSeleccionada = chip.getAttribute('data-filtro');

            tarjetas.forEach(function (tarjeta) {
                var coincide = categoriaSeleccionada === 'todas' ||
                    tarjeta.getAttribute('data-categoria') === categoriaSeleccionada;
                tarjeta.style.display = coincide ? '' : 'none';
            });
        });
    });
});
