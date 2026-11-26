# Más Metros Cotizador 0.5.2

## Exportación de cotizaciones para Excel

- El botón de exportación ahora descarga un archivo Excel nativo (`.xlsx`) y no un CSV básico.
- El reporte tiene título, encabezados corporativos, filtros, filas alternas y columnas ajustadas para facilitar su lectura y gestión comercial.
- Los estados, servicios e intereses se muestran en español.
- Teléfonos, fechas y coordenadas se conservan como texto para que Excel no los convierta a notación científica ni elimine información.
- Se añade el detalle del inventario solicitado (por ejemplo, `3 × Cama; 4 × Cajas`), junto con notas, ubicaciones, importes y condiciones de bodega.
- Los importes calculados se presentan como valores numéricos en COP, listos para ordenar, filtrar y sumar en Excel.

## Compatibilidad

La actualización conserva todas las cotizaciones, ajustes y tarifas existentes. La exportación requiere la extensión ZIP de PHP, que WordPress normalmente ya utiliza para manejar archivos `.xlsx`.
