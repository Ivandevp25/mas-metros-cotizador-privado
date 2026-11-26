# Cambios 0.5.27 · Modo solo captura

Atiende la solicitud de Más Metros mientras se revisan los cálculos de metros cúbicos y las recomendaciones de bodega y transporte: el cliente envía sus datos, pero no ve cálculos, precios ni pagos.

## Interruptor
- Nuevo ajuste **Más Metros > Ajustes > Modo del cotizador > Modo solo captura**, encendido por defecto.
- Apagado: el cotizador vuelve exactamente al comportamiento de 0.5.26 (precios, propuesta y pago con Wompi).

## Con el modo encendido
- **Todos los servicios** (local, nacional, internacional, solo bodega) y **todos los shortcodes** (`[mas_metros_cotizador]` y `[mas_metros_cotizador_diseno_1..4]`).
- Inventario y Revisión conservan el volumen estimado (m³) y todas las preguntas (bodega individual/compartida, servicios adicionales, distancia, valor asegurado). Se ocultan los textos de tarifa y descuento y el precio unitario de los servicios adicionales.
- Pantalla final: resumen sin precios (servicio, origen, destino, ítems y m³, fecha) y botón **«Enviar mi información»** con `id="enviar-cotizacion"`. Al pulsarlo se guarda la cotización, se dispara `mmc_quote_created` (HubSpot) y `cotizacion_enviada` (dataLayer), y aparece: «Gracias por compartirnos tu información. Un asesor se comunicará contigo para continuar con tu cotización y brindarte una propuesta adecuada a tus necesidades.» con el número MM.
- Ya no se guarda automáticamente al llegar a la pantalla final: se guarda con el botón (o con «Necesito un asesor»).
- Se ocultan desglose, total, reserva, saldo, bodega/vehículo recomendado, «¿Qué incluye?», «Guarda tu cotización» y el botón de pago `#reservar-tarifa` (sigue en el código, oculto).
- «Necesito un asesor» funciona igual (WhatsApp + registro de la solicitud) y está disponible desde el inicio.
- El navegador no recibe tarifas ni el cálculo (no aparecen en el código fuente ni en las respuestas del servidor).
- Wompi: el servidor rechaza crear pedidos de pago y solicitudes de reserva. Los pedidos ya creados (enlaces de pago y retornos de Wompi) siguen funcionando.
- Portada: pasos «1. Cuéntanos qué necesitas · 2. Comparte tus datos · 3. Un asesor te contacta» y subtítulo «Cotiza tu bodega o mudanza en minutos y un asesor te acompaña con una propuesta a tu medida.» (si el subtítulo no fue personalizado en Ajustes).

## Lo que recibe el equipo
- El cálculo se sigue guardando y se envía a HubSpot (`mmc_quote_created`, con `captureMode` y `referenceNote` dentro del cálculo) y a los correos comerciales, marcado como **«referencia, no confiable»**.
- El correo de confirmación al cliente usa el mensaje de gracias y no incluye ningún valor (desglose, total, reserva, bodega ni estado de pago).

## Pruebas
- Nueva prueba `tests/capture-mode.test.php`. `tests/commercial-rules.test.php` fija el modo con precios, que es el que verifica.
