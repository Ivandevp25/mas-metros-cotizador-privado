# Cambios 0.5.21

- La corrección por lotes ya no duplica todos los hallazgos seleccionados al preparar el trabajo: guarda solo sus claves y consulta cada elemento desde el resultado del escaneo. Esto reduce de forma importante el tamaño de la petición interna y evita fallos al seleccionar muchas páginas.
- El escaneo de opciones queda limitado a `mmc_options`, el ajuste real del Cotizador. Ya no lista ajustes generales de WordPress ni configuraciones ajenas.
- Las coincidencias de configuración se identifican como **Ajuste del Cotizador** y enlazan al panel de Más Metros, no a Opciones generales.
- Cuando una petición interna falla, la interfaz muestra el código HTTP o el mensaje devuelto por WordPress en lugar de un aviso genérico.
