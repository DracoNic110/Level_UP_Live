# Level Up Live — Cómo funciona

Level Up Live es una mini plataforma de streaming tipo Twitch hecha con herramientas 100 % open source:
**OBS** para producir, **nginx-rtmp** para recibir el directo, **ffmpeg** para preparar los vídeos y una **web en CodeIgniter 4** para verlo todo desde el navegador.

---

## 1. La idea en 30 segundos

```
 TU PC                                  SERVIDOR (Docker)                           NAVEGADOR
┌─────────┐   RTMP    ┌────────────────────────────┐   HLS (/hls/ninja.m3u8)   ┌──────────────┐
│  OBS    │ ───────►  │ nginx-rtmp                 │ ────────────────────────► │ Directo      │
│ (webcam,│           │  · comprueba la clave      │                           └──────────────┘
│ pantalla│           │  · emite en HLS            │   al terminar el directo
│ gráficos)│          │  · graba una copia (.flv)  │ ─────────┐
└─────────┘           │  · reenvía a YouTube (opc.)│          ▼
                      └────────────────────────────┘   ┌──────────────┐   HLS     ┌──────────────┐
                                                       │ Web (PHP)    │ ────────► │ VOD          │
   También puedes subir vídeos desde la web ─────────► │ + ffmpeg     │           │ (bajo demanda)│
                                                       │ + MySQL      │           └──────────────┘
                                                       └──────────────┘
```

* **Directo:** OBS envía el vídeo a nginx-rtmp, que lo convierte en HLS y la web lo reproduce con *hls.js*.
* **VOD automático:** cuando paras el directo, nginx avisa a la web, que convierte la grabación en un vídeo bajo demanda y lo publica sola.
* **Subir un vídeo:** desde el *Creator Studio* subes un archivo; la web lo convierte (720p + 480p adaptativo) y lo publica.
* **Quién está en directo:** la web pregunta cada pocos segundos a nginx-rtmp. Lo ven la portada, la lista de streams y la barra lateral (se actualizan solas).

---

## 2. Puesta en marcha

Solo la primera vez (o tras actualizar el proyecto), desde PowerShell en `local-environment`:

```powershell
.\\setup.ps1
```

El script construye las imágenes, espera a que MySQL esté saludable, instala las dependencias PHP, ejecuta las migraciones y carga los datos de demostración. Si prefieres hacerlo manualmente:

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php spark migrate
docker compose exec app php spark db:seed LevelUpSeeder
```

Abre **http://localhost:8080**. (phpMyAdmin: http://localhost:8081)

> **Importante:** la web lee su configuración de `www/.env` (ya incluido, con la base de datos `lvul_db`).
> Si tenías tu propio `www/.env`, asegúrate de que contiene las líneas `database.default.*` y `app.baseURL` del que se entrega.

### Direcciones útiles

| Qué | Dirección |
|---|---|
| Web | http://localhost:8080 |
| Directos | http://localhost:8080/streams |
| Vídeos bajo demanda | http://localhost:8080/vod |
| Creator Studio (emitir / subir) | http://localhost:8080/creator |
| Servidor para OBS | `rtmp://localhost/live` |
| Estado de nginx-rtmp (interno) | `http://streaming:8080/stat` (solo dentro de Docker) |

---

## 3. Hacer tu primer directo

1. Entra en **Go Live** (arriba a la derecha) → *Creator Studio*.
2. **Crea un canal** (te da una clave secreta) o entra con una clave existente. Para probar rápido, usa la clave `test` (canal *Ninja*).
3. Pon título y categoría y pulsa **Save settings**.
4. En OBS: *Ajustes → Emisión → Servicio: Personalizado…*
   * **Servidor:** `rtmp://localhost/live`
   * **Clave de retransmisión:** la de tu canal (la ves en el Studio con el botón *Show*).
5. Pulsa **Iniciar transmisión**. En unos segundos el Studio pasa a **YOU ARE LIVE**, tu canal sale como **LIVE** en la portada, en *Live Streams* y en la barra lateral.
6. Cuando paras, la grabación se convierte en un **VOD** y aparece en *Video on Demand* (el título y la categoría son los que tenías puestos). Los directos de menos de 3 segundos se descartan.

### Canales de demostración (creados por el seeder)

| Canal | Clave de OBS |
|---|---|
| Ninja | `test` |
| Shroud | `shroud` |
| Ibai | `ibai` |
| Pokimane | `pokimane` |
| Rubius | `rubius` |

Son claves sencillas a propósito para probar. En un servidor accesible desde Internet, **bórralos** y crea canales nuevos (las claves nuevas son aleatorias).

### ¿Por qué la clave no aparece en la URL del directo?

OBS emite con la **clave secreta**, pero nginx la cambia por el **nombre público** del canal (`ninja`). Así la URL del directo (`/hls/ninja.m3u8`) nunca revela la clave con la que se puede emitir.

---

## 4. Subir un vídeo (VOD)

*Creator Studio → Upload a video*: elige archivo, título, categoría y descripción.
Verás el vídeo en **My videos** como *Converting* y pasará a *Published* solo (la página se refresca). Formatos: mp4, mov, mkv, webm, avi, flv, m4v, ts (máx. 256 MB).

* Los **vídeos subidos** se convierten a HLS adaptativo (720p + 480p con lista maestra), así el reproductor se adapta a la conexión.
* Los **directos grabados** (que ya vienen de OBS en H.264/AAC) solo se reempaquetan: es casi instantáneo y mantiene la calidad original.
* Si algo falla, el vídeo queda como *Failed* con el motivo. Puedes reintentarlo a mano: `docker compose exec app php spark vod:process <id>`.

---

## 5. Publicar también en YouTube / Twitch (restream)

*Creator Studio → Publish to social networks*: pega la dirección RTMP **completa** (servidor + clave), por ejemplo:

```
rtmp://a.rtmp.youtube.com/live2/xxxx-xxxx-xxxx-xxxx
```

(En YouTube Studio → *Go live → Stream* une «Stream URL» y «Stream key» con una `/`.)
La próxima vez que emitas, nginx enviará una copia del directo a ese destino. Para apagarlo, guarda el campo vacío.

---

## 6. Trucos para OBS

* **Varias fuentes en pantalla** (mínimo del enunciado): crea una escena con webcam + captura de pantalla + fuentes extra.
* **Móvil como cámara:** abre un enlace de [VDO.Ninja](https://vdo.ninja) en el móvil y añádelo en OBS como **Fuente de navegador**.
* **TDT / TV en directo:** añade una **Fuente multimedia** con una dirección `.m3u8` (ver `eines.txt`).
* **Grafismo con datos reales:** añade una **Fuente de navegador** con
  `http://localhost:8080/overlay/ninja` → barra con nombre, título, categoría y tiempo en directo.
  Con `?chat=1` al final (`…/overlay/ninja?chat=1`) también muestra el chat. Fondo transparente.
* **Grafismos externos:** Flexyscore o Singular.live también funcionan como Fuente de navegador.

---

## 7. Mapa de la web

| Página | Qué hace |
|---|---|
| `/` Discover | Directos activos ahora, VODs más vistos de juegos y último VOD de cada creador |
| `/streams` | Lista de canales con estado LIVE/OFFLINE y filtros por categoría |
| `/streams/{id}` | Reproductor del canal + chat en directo. Si está offline lo indica y enlaza su último VOD; en cuanto empieza el directo arranca solo |
| `/vod` | Catálogo de vídeos con los mismos filtros por categoría |
| `/vod/{id}` | Reproductor de VOD + otros vídeos del creador |
| `/creator` | Estudio: ajustes del directo, datos de OBS, restream, subida y gestión de vídeos |
| `/overlay/{canal}` | Gráficos para OBS (no usa el diseño de la web) |

La **barra lateral** (común a todas las páginas) muestra todos los canales, con los que están en directo primero.
No hay cuentas ni sistema de «seguir», así que lista todos los canales.

### API JSON (la usan las propias páginas y el overlay de OBS)

| Petición | Respuesta |
|---|---|
| `GET /api/live` | Canales en directo ahora |
| `GET /api/vods?category=&limit=` | VODs publicados |
| `GET /api/vods/{id}/status` | Estado de conversión (`processing` / `ready` / `failed`) |
| `GET /api/channels/{slug}` | Datos de un canal (título, categoría, en directo, tiempo) |
| `GET/POST /api/chat/{idCanal}` | Leer / enviar mensajes del chat |

La clave secreta de un canal **nunca** sale en ninguna respuesta.

---

## 8. Qué se ha cambiado respecto al proyecto original

### Lo que se pidió

| Petición | Qué se hizo |
|---|---|
| **Página de VODs** con la misma estructura que la de streams | `VodController` + `vod/index.php` (cabecera, filtros por categoría, rejilla de tarjetas, estado vacío) y `vod/player.php`. Usan el layout común. |
| **Quitar la barra lateral redundante del reproductor** | Eliminada de `streams/player.php` y borradas sus reglas CSS; la rejilla del reproductor pasa de 3 a 2 columnas (vídeo + chat). El reproductor además ya no usa datos fijos: sirve el canal que pides. |
| **Detectar directos activos** en portada, streams y sidebar | Nueva librería `LiveStatus` (lee `/stat` de nginx-rtmp, con caché de 3 s). Las tres zonas la usan, y `levelup-live.js` las actualiza sin recargar. Solo cuenta como «en directo» quien tiene un emisor real (no un espectador esperando). |
| **Página de creador** (emitir o subir VOD) | `CreatorController` + `creator/index.php`, ver apartados 3, 4 y 5. |
| **Guardar y publicar VODs de los directos automáticamente** | nginx-rtmp graba (`record all`) y avisa a la web (`on_record_done`); la web crea el VOD y lo convierte con ffmpeg en segundo plano. |
| **Lo del enunciado que faltaba** | Base de datos (MySQL), restream a redes sociales, VOD adaptativo + miniaturas, chat, API, grafismo dinámico (overlay), diseño responsive en las páginas nuevas. |

### Otros cambios que conviene conocer

* **Base de datos real** (migraciones + seeder): `channels`, `vods`, `chat_messages`. Todo lo que antes estaba escrito a mano en las vistas (listas de canales, VODs, mensajes) ahora sale de ahí.
* **`www/.env` nuevo** con las credenciales del `.env` raíz (`lvul_db`/`lvdbadmin`). La plantilla de `_extras/Proyecto/.env` apuntaba a otra base de datos.
* **`Dockerfile`**: añade `ffmpeg` al contenedor PHP (hay que reconstruir con `--build`).
* **`docker-compose.yaml`**: el contenedor de streaming monta las carpetas de grabaciones, scripts y restream; `streaming` ahora arranca después de `nginx` (necesita su nombre para avisar a la web).
* **`docker-compose/streaming/nginx.conf`**: ahora autentica la clave, graba, avisa a la web y reenvía a otras redes.
* **Quitado de la interfaz** lo que era inventado: números de espectadores, tiempos fijos (`00:18:42`), «4.20K»… Se sustituyen por datos reales (tiempo en directo, visitas de un VOD). Los botones «Like» y «Gift» del reproductor se eliminaron porque no hay cuentas; «Share» ahora funciona.
* **Mejoras menores**: el botón *Go Live* es un enlace al Studio, las filas de la barra lateral son enlaces a cada canal, los `<main>` anidados pasan a `<div>`, se arregla un `</div>` sobrante en `streams/index.php`, y se añadieron los estilos que faltaban (`levelup-thumbnail-content`, estado vacío…). `indexPage` queda vacío para URLs limpias (`/creator`, no `/index.php/creator`).
* **Seguridad**: formularios con CSRF, comprobación de extensión y tamaño al subir, claves aleatorias, callbacks de nginx protegidos con un secreto (`STREAM_CALLBACK_TOKEN`), nombres de archivo validados, chat sin HTML.

### Archivos nuevos principales

```
docker-compose/streaming/scripts/restream.sh      reenvío a YouTube/Twitch
www/app/Config/LevelUp.php                        ajustes (categorías, calidades, límites…)
www/app/Libraries/LiveStatus.php                  ¿quién está en directo?
www/app/Libraries/VodProcessor.php                ffmpeg: grabación/subida -> HLS + miniatura
www/app/Commands/VodProcess.php                   php spark vod:process <id>
www/app/Controllers/  Vod, Creator, Api, Overlay, StreamingHook
www/app/Models/       Channel, Vod, ChatMessage
www/app/Database/     Migrations (3) + Seeds/LevelUpSeeder
www/app/Views/        vod/, creator/, overlay/, partials/vod_card.php
www/public/assets/js/levelup-live.js              refresco automático del estado en directo
www/public/vods/demo-test-pattern/                un VOD de demostración
```

---

## 9. Cumplimiento del enunciado

| Requisito | Dónde |
|---|---|
| Varios streams en una pantalla, grafismo, fuentes diversas | OBS (apartado 6) |
| Consumo desde navegador | Web + hls.js |
| Vídeo publicado en redes sociales | Restream (apartado 5) |
| Directo y VOD | `/streams` y `/vod` |
| Procesos locales + núcleo | Producción en OBS (local), servicio en Docker (servidor simulado) |
| Opcional: responsive | Páginas nuevas y existentes con el mismo CSS responsive |
| Opcional: grafismo dinámico | `/overlay/{canal}` (API + BD) |
| Opcional: VOD enriquecido | Miniaturas + calidades adaptativas (subtítulos/audios: no) |
| Opcional: base de datos / API / chat | Sí (el chat usa consultas periódicas, no WebSockets) |

**Entregables que dependen de ti:** mock-up, vídeo demo y presentación. Este README sirve de base para la memoria.

---

## 10. Problemas frecuentes

| Síntoma | Qué mirar |
|---|---|
| OBS no conecta o se corta al instante | Clave mal copiada. Mira `docker compose logs streaming` (verás «publish failed» si la web la rechazó). Comprueba que `docker compose ps` muestra la web (`nginx`) arriba. |
| Emito pero la web dice OFFLINE | Espera ~10 s (se refresca cada 10 s). Prueba `docker compose exec app php -r "echo file_get_contents('http://streaming:8080/stat');"` y busca tu canal. |
| Al terminar el directo no aparece el VOD | Mira *My videos*: si está *Converting*, espera; si *Failed*, lee el motivo. Revisa `www/writable/logs/` y que existe `www/writable/recordings/`. |
| `Class not found` / pantalla en blanco | Falta `docker compose exec app composer install`. |
| Error de base de datos | Falta `migrate` o el `www/.env` no coincide con el `.env` raíz. |
| La subida falla con archivos grandes | El límite es 256 MB (`docker-compose/PHP/uploads.ini` y `docker-compose/nginx/project.conf`). |
| Windows: el restream no funciona | `restream.sh` debe tener saltos de línea LF (el `.gitattributes` lo fuerza al clonar). |
| El directo tiene ~6-10 s de retraso | Es normal en HLS. Se puede bajar con `hls_fragment` en `nginx.conf`. |

---

## 11. Qué se ha probado y qué no

En un entorno de pruebas con **CodeIgniter 4.7.2 real (SQLite)** y **ffmpeg real** se ejecutaron: migraciones y seeder, todas las rutas, formularios con CSRF, el flujo completo del Studio, la subida real de vídeos, la conversión (copia directa, escalera 720p/480p, sin audio, archivo corrupto, directo demasiado corto), los *callbacks* de nginx (token, clave válida/inválida, duplicados, rutas maliciosas), el chat y la detección de directos con un `/stat` simulado.

**No se pudo probar aquí** (no hay Docker en ese entorno): la integración real de los contenedores (nginx-rtmp con las directivas `on_publish`/`record`/`exec_push`, MySQL), la reproducción en un navegador con hls.js y el aspecto visual del CSS. Está escrito siguiendo la documentación de nginx-rtmp, pero la primera vez conviene hacer un directo de prueba y revisar los logs si algo no cuadra.
