# magika-php

[![tests](https://github.com/RikyMds/magika-php/actions/workflows/tests.yml/badge.svg)](https://github.com/RikyMds/magika-php/actions/workflows/tests.yml)
[![Packagist](https://img.shields.io/packagist/v/rikymds/magika-php)](https://packagist.org/packages/rikymds/magika-php)
[![Licencia: MIT](https://img.shields.io/badge/licencia-MIT-blue.svg)](LICENSE)

Averigua desde PHP qué es **realmente** un archivo con [Magika](https://github.com/google/magika), el modelo de aprendizaje profundo de código abierto de Google para detectar tipos de archivo, y comprueba si su extensión dice la verdad.

Pensado para funcionar donde suele vivir PHP: **hosting compartido**. Sin `exec()`, sin binario nativo, sin root, y con respaldo automático en `finfo` si algo falla.

*[Read in English](README.md)*

```php
use RikyMds\Magika\FileTypeDetector;
use RikyMds\Magika\Magika;

$detector = new FileTypeDetector(Magika::fromEnv());
$file = $detector->detect($_FILES['doc']['tmp_name'], $_FILES['doc']['name']);

$file->label;              // "png"
$file->mimeType;           // "image/png"
$file->extensionMatches;   // false: se subió como "factura.pdf"
$file->isAllowed(['pdf']); // false
```

## Por qué

Mirar la extensión no demuestra nada, y `finfo` (libmagic) solo conoce los formatos que tienen una firma fija: no distingue un CSV de un JSON o de un script de Python, y con algunos binarios también se equivoca. Magika lee el contenido con una red neuronal pequeña y reconoce más de 200 tipos, también formatos de texto.

Magika se distribuye como paquete de Python y como binario de línea de comandos, y en un hosting compartido normal ninguno de los dos es fácil de llamar desde PHP:

- `exec()` y `shell_exec()` están deshabilitados. `proc_open()` normalmente no.
- El binario oficial de `magika` pide una glibc reciente (2.38 al escribir esto) y muchos servidores tienen una más antigua.
- El Python del sistema suele ser demasiado viejo (3.6); Magika necesita 3.8 o superior.
- `onnxruntime` crea un hilo por núcleo y choca con el límite de procesos de la cuenta: `Resource temporarily unavailable`.

Este paquete resuelve cada punto: habla con el paquete de Python de Magika mediante `proc_open()`, fuerza un solo hilo, mata el proceso si tarda demasiado e incluye un script que instala un Python portable con Magika en tu carpeta personal, sin root. Si Magika falta, tarda o falla, `FileTypeDetector` pasa a `finfo` sin decir nada, así que las subidas siguen funcionando.

## Características

- **Sin framework**: PHP 8.1+ puro y sin dependencias. Vale para Laravel, Symfony, WordPress o nada.
- **Un proceso por lote**: identifica todos los archivos de una subida en una sola ejecución (~0,2–0,3 s con la carga del modelo).
- **No rompe tus subidas**: tiempo agotado, fallo, Python o `magika` ausentes → respaldo en `finfo`, con el motivo en `lastError()`.
- **Veredictos honestos**: `extensionMatches` es `true`, `false` o `null` («no se puede saber»). Un archivo de texto llamado `.log` no se marca solo por no llamarse `.txt`.
- **Listas de tipos permitidos por contenido**: `isAllowed(['pdf', 'png'])` comprueba lo que el archivo *es*, no cómo se llama.
- **`magika-check`**: comando de diagnóstico que te dice exactamente qué falta en tu servidor.
- **`install-magika.sh`**: Python portable y Magika en `~/magika`, con checksum verificado, sin root y sin necesitar `xz`.

## Requisitos

- PHP 8.1 o superior con `proc_open()` habilitado.
- `ext-fileinfo` (recomendada, para el respaldo).
- Python 3.8+ (las pruebas automáticas usan de 3.10 a 3.14) con el paquete [`magika`](https://pypi.org/project/magika/) (unos 300 MB con sus dependencias). En Linux hace falta glibc 2.28 o superior. Sin Magika el paquete sigue funcionando, solo con `finfo`.

## Instalación

```bash
composer require rikymds/magika-php
```

Después instala Magika. Elige una opción:

**A. Controlas el servidor** (VPS, Docker, tu equipo):

```bash
pip install magika
# MAGIKA_PYTHON = lo que devuelva: which python3
```

**B. Hosting compartido** (con SSH, sin root): usa el instalador incluido. Descarga un Python portable de [python-build-standalone](https://github.com/astral-sh/python-build-standalone), lo comprueba con el `SHA256SUMS` de la misma versión e instala Magika en `~/magika`:

```bash
sh vendor/rikymds/magika-php/scripts/install-magika.sh
# MAGIKA_PYTHON=/home/<tu-usuario>/magika/python/bin/python3
```

Más detalles y solución de problemas: [docs/shared-hosting.md](docs/shared-hosting.md) (en inglés).

**Compruébalo:**

```bash
vendor/bin/magika-check --python=/home/<tu-usuario>/magika/python/bin/python3
```

## Uso

### Validar una subida

```php
$detector = new FileTypeDetector(new Magika('/home/tu-usuario/magika/python/bin/python3'));

$upload = $_FILES['documento'];
$file = $detector->detect($upload['tmp_name'], $upload['name']);

if (!$file->isAllowed(['pdf', 'jpg', 'png'])) {
    http_response_code(422);
    exit('Solo se aceptan archivos PDF, JPG o PNG.');
}

if ($detector->lastError()) {
    // Magika no pudo ejecutarse y decidió finfo. Regístralo: si pasa en cada
    // petición, la instalación está rota.
    error_log('magika-php: ' . $detector->lastError()->getMessage());
}
```

`detect()` recibe por un lado la ruta del archivo que hay que leer y por otro el nombre que le dio el usuario, porque el archivo temporal de PHP no tiene extensión.

### Varios archivos a la vez

Arrancar Python y cargar el modelo es casi todo el coste, así que pasa la subida entera en una llamada:

```php
$files = [];
foreach ($_FILES['files']['tmp_name'] as $i => $tmp) {
    $files[$tmp] = $_FILES['files']['name'][$i];
}

foreach ($detector->detectMany($files) as $path => $file) {
    if ($file->isMismatch()) {
        // por ejemplo, un ejecutable subido como vacaciones.jpg
    }
}
```

### Configuración por variables de entorno

`Magika::fromEnv()` lee `MAGIKA_PYTHON` (y opcionalmente `MAGIKA_TIMEOUT`, en segundos, 10 por defecto) y devuelve `null` si no está definida, con lo que `FileTypeDetector` usa solo `finfo`. Útil para desarrollar en local sin Python.

El README en inglés tiene además un ejemplo de regla de validación para Laravel, el uso a bajo nivel de la clase `Magika` y la tabla completa de lo que devuelve `Detection`.

## Qué no es

Identifica **tipos** de archivo. No es un antivirus: un archivo cuya extensión coincide puede ser malicioso, y que no coincida no demuestra que haya malware. Mantén las precauciones de siempre con las subidas: nombres aleatorios, guardarlas fuera de la carpeta pública, límites de tamaño, y nunca ejecutarlas ni incluirlas.

## En producción

[ARevo Scanner](https://arevoscanner.arevo.net), una herramienta gratuita que comprueba si un archivo es realmente lo que dice su extensión, usa desde septiembre de 2026 el código del que nació este paquete, en un hosting compartido.

## Créditos y licencia

[Magika](https://github.com/google/magika) lo desarrolla Google bajo licencia Apache 2.0. Este paquete es un proyecto independiente, sin relación con Google ni respaldo suyo, y no incluye Magika: llama al paquete de Python que instalas tú.

magika-php se publica con [licencia MIT](LICENSE).
