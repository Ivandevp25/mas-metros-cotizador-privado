# Cambios 0.5.19

- Se incorpora **WhatsApp temporal** como submenú real de **Más Metros**, inmediatamente después de **Tarifario**.
- La consola busca exclusivamente el número de prueba `573000000000`, aun si está escrito con espacios, paréntesis o guiones.
- Permite escanear contenido de páginas, entradas, plantillas de Elementor, metadatos y opciones; muestra URL, slug, ubicación y un fragmento de contexto antes de modificar algo.
- La corrección requiere selección explícita de cada hallazgo y cambia solamente el número de prueba por `+57 310 258 5050` / `573102585050`.
- Los números legítimos ya configurados no se incluyen en el patrón de búsqueda ni se reemplazan.
- Incluye una protección pública temporal, desactivada inicialmente, que corrige la salida visual y los enlaces sin cambiar el contenido guardado mientras se revisan los resultados.
- El Cotizador usa ahora `573102585050` como número predeterminado para instalaciones nuevas y para su valor de respaldo en el navegador.
- Este módulo no crea ni actualiza contactos, propiedades, fuentes, campañas ni atribución de HubSpot.
