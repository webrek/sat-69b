# SAT 69-B

[![Última versión](https://img.shields.io/github/v/tag/webrek/sat-69b?sort=semver&label=versión&style=flat-square)](https://github.com/webrek/sat-69b/releases)
[![Tests](https://img.shields.io/github/actions/workflow/status/webrek/sat-69b/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/webrek/sat-69b/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/php-%5E8.2-777bb4?style=flat-square)](https://php.net)
[![Licencia](https://img.shields.io/github/license/webrek/sat-69b?style=flat-square)](LICENSE)

Verifica RFCs contra la **lista del artículo 69-B del SAT** — los contribuyentes
que el SAT señala por facturar operaciones simuladas (EFOS/EDOS). Útil para
tamizar proveedores y clientes antes de deducir o acreditar sus comprobantes.

Un **núcleo independiente de framework** (PHP + mbstring) con un **puente opcional para
Laravel** que descarga el CSV oficial, lo cachea y expone una *facade* y comandos.

```php
use Webrek\Sat69b\Laravel\Facades\Sat69b;

Sat69b::isBlacklisted('AAA010101AA1');   // true si es presunto o definitivo
Sat69b::isListed('AAA010101AA1');        // true aunque haya sido desvirtuado
$contribuyente = Sat69b::check('AAA010101AA1');
$contribuyente?->status->label();        // "Definitivo"
```

> Esto es una herramienta de **tamizado** sobre la publicación oficial del SAT.
> La fuente de verdad es el listado del SAT y el Diario Oficial; valida los
> hallazgos antes de tomar decisiones fiscales o contractuales.

## Las situaciones del 69-B

| Situación | ¿En lista negra? | Significado |
| --- | --- | --- |
| **Presunto** | Sí | El SAT presume operaciones simuladas. |
| **Definitivo** | Sí | Quedó definitivo tras no desvirtuar. |
| **Desvirtuado** | No | El contribuyente aclaró su situación. |
| **Sentencia favorable** | No | Un tribunal le dio la razón. |

`isBlacklisted()` es verdadero solo para **presunto** y **definitivo**.

## Instalación

```bash
composer require webrek/sat-69b
```

### En Laravel

El *service provider* se descubre automáticamente. Descarga el listado (idealmente
de forma programada) y consúltalo:

```bash
php artisan sat69b:sync            # descarga y cachea el listado oficial
php artisan sat69b:check AAA010101AA1
```

```php
// routes/console.php — mantenlo fresco
use Illuminate\Support\Facades\Schedule;

Schedule::command('sat69b:sync')->daily();
```

Publica la configuración para ajustar la URL, el caché o el *timeout*:

```bash
php artisan vendor:publish --tag=sat-69b-config
```

Si el caché está frío, la primera consulta descarga el listado sola; aun así
conviene programar `sat69b:sync` para no pagar esa descarga en una petición de
usuario.

### En cualquier otro lado

No hay dependencia de framework. Parsea el CSV oficial con `CsvParser` y consulta
con `Checker` sobre cualquier implementación de `Webrek\Sat69b\Contracts\Listado`
(se incluye `InMemoryListado`):

```php
use Webrek\Sat69b\{Checker, CsvParser, InMemoryListado};

$contribuyentes = (new CsvParser)->parse(file_get_contents('Listado_Completo_69-B.csv'));
$checker = new Checker(new InMemoryListado($contribuyentes));

$checker->isBlacklisted('AAA010101AA1');
```

Para una fuente propia (una tabla, un servicio), implementa la interfaz
`Listado` y pásala al `Checker`.

## Actualización, frescura y fallos de la fuente

El núcleo requiere PHP 8.2+ y **ext-mbstring**. Instala/habilita esa extensión
antes de actualizar; Composer valida el requisito también sin dependencias de
desarrollo. El parser acepta UTF-8 y convierte entradas Windows-1252 a UTF-8.

La URL predeterminada usa el listado HTTPS enlazado en
[Datos Abiertos del SAT](https://www.sat.gob.mx/minisitio/DatosAbiertos/contribuyentes_publicados.html).
El 20 de diciembre de 2026 se verificó el enlace con una solicitud HEAD que
respondió HTTP 200; esa comprobación no garantiza disponibilidad futura ni la
fecha de los datos. Si publicaste la configuración antes, actualiza `SAT_69B_URL`
o el valor local: no se sobrescribe tu configuración. Las fuentes personalizadas
también deben usar HTTPS y no pueden redirigir a HTTP. Se mantiene la verificación
normal de certificados.

`CsvParser::parse()` distingue un CSV vacío válido (encabezados RFC/Situación sin
filas, devuelve `[]`) de un documento inválido (HTML, encabezados incompletos o
filas sin RFC/situación reconocida, lanza `InvalidListadoException`). Ya no
omite filas inválidas silenciosamente. Por defecto el puente Laravel rechaza
reemplazar una lista con cero registros; `sat-69b.allow_empty = true` permite
explícitamente ese resultado para fuentes que lo necesiten.

El cache guarda un único snapshot con `format`, `fetched_at` y `entries`. El TTL
controla su **frescura**, también en procesos persistentes; el último snapshot
válido se conserva en el cache después del TTL para diagnóstico/recuperación.
Una consulta con datos vencidos intenta actualizar y **lanza una excepción** si
no puede obtener una lista válida. No convierte el fallo en `false`, ni presenta
el snapshot vencido como datos actuales. Un refresco fallido conserva la versión
anterior; no hay garantía frente a expulsión del cache o pérdida del backend.

Tras actualizar, ejecuta `php artisan sat69b:sync` antes de reanudar consultas.
El formato anterior no tenía una fecha confiable: se descarga de nuevo en su
primer uso y solo se reemplaza después de validar la descarga. Los errores del
parser ahora son explícitos; ajusta consumidores que dependían de obtener `[]`
para cualquier contenido.

```php
use Webrek\Sat69b\Laravel\Facades\Sat69b;

// Después de una consulta o de un intento de sincronización en esta instancia:
$status = Sat69b::syncStatus();
$status?->fetchedAt;     // instante de descarga validada; no fecha de publicación SAT
$status?->lastAttemptAt;
$status?->stale;
$status?->lastError;     // clase de la excepción del último intento fallido
$status?->count;         // filas de la última versión validada cargada
```

Los diagnósticos no hacen una descarga. `lastError` describe la instancia actual,
no un registro persistente de errores entre workers; registra las excepciones y
supervisa el resultado de `sat69b:sync` para observabilidad centralizada.
`syncStatus()` es `null` para implementaciones de `Listado` que no implementan la
interfaz opcional `ObservableListado`. Un cache compartido permite que un worker
lea la versión actualizada por otro cuando debe revalidar su copia local.

## Pruebas

```bash
composer test
```

La suite del núcleo (`tests/Unit`) corre sin framework; la de Laravel
(`tests/Feature`) simula la descarga del CSV con `Http::fake()`.

## Contribuir

Consulta [CONTRIBUTING.md](CONTRIBUTING.md). Corre `make check` antes de abrir un
*pull request*.

## Seguridad

Reporta vulnerabilidades a través del
[formulario de avisos de seguridad](https://github.com/webrek/sat-69b/security/advisories/new),
no como *issues* públicos. Consulta [SECURITY.md](SECURITY.md).

## Licencia

Licencia MIT (MIT). Consulta [LICENSE](LICENSE).
