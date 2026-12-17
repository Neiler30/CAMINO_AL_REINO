# Auditoría de Camino al Reino · 16 de diciembre de 2026

## Limpieza verificada

Antes de la reorganización había 2.611 archivos. Se comparó cada archivo retirado con la copia externa por SHA-256. Se eliminaron 846 archivos, 198.014.446 bytes en total (188,84 MiB).

| Grupo | Archivos | Bytes |
| --- | ---: | ---: |
| Capturas de pruebas | 686 | 158.378.188 |
| Arte y animaciones anteriores sin consumo activo identificado | 55 | 37.510.336 |
| Respaldos históricos en el árbol del servidor | 55 | 1.903.061 |
| Resultados antiguos de pruebas | 43 | 68.450 |
| Entradas antiguas, duplicados y listado desactualizado | 7 | 154.411 |

Se cotejaron rutas literales en las páginas, estilos, scripts y catálogos. También se revisaron patrones de rutas dinámicas y campos de eventos, modales y recompensas de la base local. El inventario individual con sus hashes se encuentra en `limpieza-verificada.json` junto al respaldo privado. La comprobación estática no cubre todas las posibles configuraciones futuras del panel.

Se conservaron los retratos de reserva y recursos usados por el HUD, la selección dinámica de eventos, la biblioteca del Estudio de diseño, los mapas y las fuentes del Game UI Kit. Los PNG originales con equivalente WebP de `imgs/mobile` se conservan en el proyecto y se omiten del ZIP de ejecución.

## Observaciones

- El catálogo editorial de logros contiene 194 rutas de arte sin archivo específico que ya estaban ausentes al comenzar. De ellas, 162 tienen un recurso provisional en disco y 32 corresponden a capas planificadas sin sustituto. Se conservaron sus definiciones e instrucciones de arte. Las dependencias de Bootstrap y Font Awesome que aún usan CDN requieren red.
- Los accesos antiguos a reinicio redirigen al panel protegido. Se retiró la implementación antigua de reinicio global. La limpieza no ejecuta reinicios ni borra datos de usuarios.
- El ZIP de ejecución no contiene la base de datos, el entorno privado, las pruebas ni el taller local. La copia de seguridad de archivos tampoco sustituye a un respaldo de MySQL.
- La verificación local cubre las rutas públicas, las redirecciones antiguas, el rechazo de acceso anónimo a administración, el acceso explícito del jugador y el diseño móvil. Antes de publicar hay que probar el dominio HTTPS, los permisos y la base del hosting.
