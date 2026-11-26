# Cambios 0.5.26

- Señales dataLayer `cotizacion_enviada` tras el guardado exitoso y `reserva_pagada` tras confirmar el pago en el navegador.
- `reserva_pagada` incluye `transaction_id` (ID del pedido WooCommerce), `value` (importe pagado) y `currency`. No se envían datos personales.
- Se limita la repetición por evento e identificador en el navegador. No sustituye una deduplicación entre dispositivos ni asegura medición si el cliente no regresa o el navegador bloquea etiquetas.
- Las etiquetas y activadores de GTM deben configurarse y probarse por separado.
