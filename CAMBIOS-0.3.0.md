# Versión 0.3.0

## Pantalla final

Resumen de servicio y trayecto, inventario, fecha, desglose, subtotal, descuento, total estimado, reserva, saldo e inclusiones. Estructura basada en la referencia gráfica del cliente, conservando la identidad del plugin.

La cotización se registra automáticamente al llegar a esta pantalla, después del consentimiento. El servidor calcula el importe que se muestra y guarda, evitando dos motores de cálculo diferentes.

“Reservar tarifa” registra intención de reserva en la misma cotización. No cobra, no acredita un pago y no confirma disponibilidad. El listado destaca estas solicitudes en naranja con “Quiere reservar · pendiente de pago”. El interés, la reserva estimada y las condiciones de bodega también se exportan al CSV.

El bloque de correo conserva un correo de contacto y permite guardar/reintentar, pero no promete enviar correos: este servicio continúa desactivado.

## Bodegas

Catálogo activo de 71 productos extraído de la hoja “Precios normales” del archivo TARIFARIO_SOLO_BODEGAS_2026 (2) (1).xlsx. Incluye bodegas individuales de Bogotá, Barranquilla, Cali y Medellín y compartidas de Bogotá. Los m² se extraen de cada descripción; no se aplica una conversión universal a productos no documentados.

La bodega se selecciona por ciudad, tipo y capacidad suficiente para el volumen. El descuento del 10 % aplica exclusivamente al primer mes de bodega. Desde el segundo mes se muestra la tarifa normal de esa bodega. Los adicionales conservan el descuento configurado; no se repiten automáticamente en la mensualidad. Ejemplo: Bogotá individual 10 m³ / 4 m², tarifa normal $340.000, primer mes $306.000.

Esta actualización usa data/storage-2026.json como catálogo de bodegas; no utiliza los antiguos precios de bodega que ya incluían descuento. No recalcula cotizaciones históricas.

## Precio disponible y faltante

Las tarifas aplicables muestran importes. Si falta volumen, puede ingresarse en revisión o calcularse seleccionando muebles/categorías. La póliza opcional se calcula sobre el valor declarado de los bienes.

Para internacional, ciudades/rutas no cubiertas o bodegas que exceden el catálogo, no se inventa una cifra. Se muestran los conceptos conocidos y se identifica el total como pendiente de tarifa. Estas solicitudes igualmente permiten pedir asesoría o expresar intención de reserva, sin atribuirles un importe completo falso.

## Instalación y alcance

Actualiza el plugin con el nuevo ZIP, conservando el mismo nombre de carpeta. Mantiene los shortcodes y las opciones existentes. Realiza una copia de seguridad y prueba primero en una página de pruebas; después purga LiteSpeed Cache.

Pruebas realizadas en PHP local con funciones WordPress simuladas y navegador de escritorio/móvil. No se ha instalado esta versión en el WordPress remoto. No incluye correo automático, pasarela de pago ni HubSpot. El importador XLSX preexistente archiva filas para revisión; no sustituye por sí solo el catálogo activo.
