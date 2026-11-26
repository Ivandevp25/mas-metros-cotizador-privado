# Cambios 0.5.8 · Panel, orden en tiempo real e Inventario

- El panel de envío se inserta dentro del mismo contenedor del listado de Cotizaciones, ocupa su ancho disponible y deja de quedar detrás del menú lateral.
- Correo, tamaño del lote y botón permanecen alineados cuando existe espacio; en pantallas estrechas se acomodan sin quedar ocultos.
- Cada lote vuelve a consultar WordPress y toma únicamente las cotizaciones publicadas que existen en ese momento. Se procesan por fecha e ID, desde la más antigua hasta la más nueva. Las cotizaciones eliminadas o enviadas antes al mismo destinatario no se incluyen.
- La barra recalcula el total con cada lote para reflejar eliminaciones o nuevas cotizaciones durante el proceso.
- El Excel usa encabezados azules; se retiró el naranja.
- Se corrigió el formato que mostraba identificadores, números de línea y cantidades como moneda.
- La hoja Inventario agrupa visualmente todas las filas del mismo ticket, elimina columnas redundantes y conserva artículo, cantidad y observaciones libres.
