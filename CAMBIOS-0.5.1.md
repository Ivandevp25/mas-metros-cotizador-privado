# Más Metros Cotizador 0.5.1

## Corrección de Solo bodega

- La ruta de **Solo bodega** ahora pasa por: datos, fecha, servicio, contacto, origen, inventario, revisión y cotización.
- Se omiten destino, cuidado especial y la pregunta final de interés en bodega, ya que pertenecen al flujo de mudanza y causaban un recorrido incorrecto.
- Al editar una cotización de bodega, el botón vuelve a la revisión en lugar de permanecer en la propuesta.
- Las mudanzas locales conservan su pantalla de destino y su recorrido completo.

## Verificación

- Recorrido automatizado en navegador para Solo bodega y mudanza local.
- Prueba de servidor para crear una cotización de bodega sin destino y aplicar la tarifa correspondiente.
- Pruebas existentes de tarifas, pagos, notificaciones, reintentos y modal de pago ejecutadas correctamente.
