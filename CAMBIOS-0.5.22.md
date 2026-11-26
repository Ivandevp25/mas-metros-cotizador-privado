# Cambios 0.5.22

- Se agregó una migración automática e idempotente para reemplazar únicamente el número de prueba `573000000000` por el número oficial `573102585050` guardado en los ajustes del Cotizador.
- La migración reconoce el marcador aunque esté escrito con espacios, guiones, paréntesis o el prefijo `+`; no modifica ningún otro número de WhatsApp configurado.
- El botón de WhatsApp recibe el número oficial desde los ajustes migrados, tanto en el asistente principal como en sus variantes compatibles.
- Cada cotización conserva el contexto de atribución de HubSpot (`hubspotutk`, URL y nombre de página) en el momento exacto del envío.
- El Cotizador publica el evento `mmc_quote_created` después de guardar todos los datos e imágenes. El conector Más Metros · HubSpot lo utiliza para enviar el canal Cotizador sin duplicar contactos.
