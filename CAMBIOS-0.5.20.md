# Cambios 0.5.20

- La consola de WhatsApp se concentra en contenido publicado y deja de recorrer metadatos pertenecientes a revisiones y adjuntos de WordPress.
- Se omiten transients, site transients y tareas programadas al revisar opciones, para no mostrar cachés como si fueran URLs reales.
- La búsqueda se restringe al patrón exacto del número de prueba: `57` + `3` + nueve ceros. No captura números de once dígitos parecidos.
- El resumen ya no muestra la cantidad de filas técnicas inspeccionadas; presenta solo las URLs, plantillas y ajustes reales encontrados.
- La columna **Ejemplo** ahora se centra alrededor del número detectado, para comprobar visualmente cada resultado antes de aplicar la corrección.
