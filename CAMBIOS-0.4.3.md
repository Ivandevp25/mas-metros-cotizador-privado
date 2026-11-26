# Más Metros Cotizador 0.4.3

## Corrección del inicio del pago

- Corrige el error `Cannot read properties of null (reading 'classList')` que podía aparecer después de guardar una cotización y pulsar **Pagar la reserva**.
- El contenedor del modal de pago continúa moviéndose al nivel superior de la página para permanecer por encima del hero, pero ahora también puede localizarse a sí mismo después de ese movimiento.
- La cotización ya guardada no se duplica: el flujo continúa creando el pedido de WooCommerce y abriendo Wompi con el valor recalculado por el servidor.

No se modifican credenciales, llaves de Wompi, tarifas ni el modo de pruebas.
