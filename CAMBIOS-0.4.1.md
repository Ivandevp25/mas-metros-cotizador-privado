# Más Metros Cotizador 0.4.1

## Experiencia visual de pago

- Rediseña las dos variantes del endpoint `order-pay` de WooCommerce.
- Añade fondo azul de marca, tarjeta blanca, acentos naranjas y mejor jerarquía visual.
- Presenta las marcas Más Metros y Wompi dentro de un encabezado de pago protegido.
- Incluye señales visibles de importe verificado, conexión cifrada y protección de la tarjeta.
- Mejora la tabla del pedido, los avisos, el selector de Wompi y los botones de pago.
- Corrige el exceso de espacio de la vista de reintento después de cancelar en Wompi.
- Incluye comportamiento adaptable para escritorio, tableta y móvil.
- Usa la retícula original facilitada por Más Metros en lugar de formas circulares decorativas.
- Sustituye el aviso verde por una franja azul clara con acento naranja y separa el botón de Wompi para evitar superposiciones.

## Seguridad

- No modifica el importe, el estado, las llaves ni el flujo transaccional.
- WooCommerce continúa creando y verificando el pedido.
- El plugin oficial de Wompi continúa procesando la tarjeta y la transacción.
- Los nuevos archivos solo se cargan en el endpoint de pago de pedidos.
