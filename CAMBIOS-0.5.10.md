# Cambios 0.5.10 · Botón y progreso persistente

- Se corrigió el texto del botón de envío, que es un campo `input`: durante el proceso ahora muestra realmente **Cancelar envío automático** y no solo cambia a color rojo.
- Al cancelar muestra **Continuar envío**; ante un fallo muestra **Reintentar envío**.
- La barra reconstruye el avance a partir de las marcas guardadas en las cotizaciones existentes. Al recargar o volver a Cotizaciones conserva una posición como `30 / 86` y muestra cuántas siguen pendientes.
- Cada respuesta del servidor incluye el total existente y el total acumulado enviado al destinatario, por lo que eliminaciones o nuevas cotizaciones actualizan el contador correctamente.
