# Cambios 0.5.6 · Automatización y diseño de correos

## Envío progresivo desde Cotizaciones

- El panel de envío ahora inicia un proceso automático: manda el lote seleccionado, espera 12 segundos y sigue hasta que no queden cotizaciones pendientes para ese correo.
- Incluye barra de progreso, contador, estado y lista de tickets procesados durante la sesión.
- Si el navegador se cierra o se pierde la conexión, el proceso se detiene de forma segura. Al volver a iniciar, continúa con las cotizaciones pendientes sin repetir las ya marcadas como enviadas.

## Correos completos de Más Metros

- Se rediseñó la plantilla visual con identidad de Más Metros (azul institucional y acento naranja), jerarquía clara y datos con ajuste de texto para contenido largo.
- La confirmación al cliente, el aviso comercial, el comprobante de reserva y las copias por lote comparten una ficha completa: cliente, cotización, estado, origen, destino, barrio, inmueble, apartamento/unidad, piso, ascensor, interés en bodega, inventario, desglose, importes, reserva/pago, notas y coordenadas disponibles.
- En **Más Metros > Ajustes** se pueden ingresar varios destinatarios comerciales; se separan mediante coma, punto y coma o salto de línea. Cada destinatario recibe una copia independiente y no se duplica en eventos repetidos.
