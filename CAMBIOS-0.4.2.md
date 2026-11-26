# Más Metros Cotizador 0.4.2

## Pago y retorno

- El modal de pago se mueve al nivel superior del documento para que imágenes, textos, transformaciones o capas del inicio nunca puedan quedar delante.
- Un pedido de la calculadora que ya figure pagado, procesando o completado se redirige desde `order-pay` al cotizador y muestra el resultado real de WooCommerce.
- Los pagos fallidos o cancelados muestran **Reintentar pago**. El servidor comprueba el token, vuelve a verificar que no exista pago y reabre el mismo pedido con el mismo importe.
- Los reintentos se bloquean para pedidos pagados, reembolsados, retenidos o aún pendientes, evitando cobros paralelos.
- Las rutas `order-pay` y `order-received` verifican la clave propia del pedido antes de emitir el retorno con token.

## Ubicaciones

- Se retiraron el mapa, Leaflet y las solicitudes de OpenStreetMap del flujo público.
- Ciudad, dirección y barrio son obligatorios en origen y destino (excepto el destino de un servicio exclusivo de bodega).
- Las direcciones deben incluir letras, números y una estructura de vía reconocible; entradas como `1111` o `dirección 1111` son rechazadas también en el servidor.
- Se agregó la pregunta **¿Es un apartamento?**. Al responder sí, apartamento y piso se vuelven obligatorios y aparece la pregunta del ascensor.
- No se presenta esta validación como geocodificación real. Google Places queda como una integración futura que requerirá una clave independiente y restringida.

## Verificación

- Pruebas aisladas de creación, reutilización, fallo, reintento, bloqueo de duplicados, aprobación y consulta de pedidos.
- Pruebas de validación de ciudades, direcciones, barrio y campos condicionales de apartamento.
- Revisión visual automatizada de la pantalla de origen sin mapa y del modal por encima de una capa alta simulada.
