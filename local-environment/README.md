# Level_UP_Live — entorno local

Proyecto de TV Digital I: plataforma de streaming tipo Twitch con OBS, nginx-rtmp, HLS, VOD y restream.

## Requisitos

- Docker Desktop actualizado y ejecutándose.
- Windows 10/11 con PowerShell (se incluye `setup.ps1`).
- OBS Studio para producir y emitir.
- Opcional: FFmpeg instalado en el PC si se quieren probar emisiones desde la terminal. La aplicación PHP ya incluye FFmpeg dentro del contenedor.

## Inicio desde cero (Windows)

1. Descomprime el ZIP.
2. Abre PowerShell en la carpeta `local-environment`.
3. Ejecuta:

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\setup.ps1
```

El script construye la imagen PHP, inicia los servicios, espera a que MySQL esté preparado, instala las dependencias PHP, crea las tablas mediante las migraciones y carga los canales y el VOD de demostración.

También puedes ejecutar los pasos manualmente:

```powershell
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php spark migrate
docker compose exec app php spark db:seed LevelUpSeeder
```

La primera construcción puede tardar varios minutos porque descarga las imágenes y compila las extensiones PHP.

## Direcciones locales

| Servicio | Dirección |
|---|---|
| Level_UP_Live | http://localhost:8080 |
| Creator Studio | http://localhost:8080/creator |
| Streams | http://localhost:8080/streams |
| VOD | http://localhost:8080/vod |
| phpMyAdmin | http://localhost:8081 |
| nginx-rtmp stats (desde la red Docker) | http://streaming:8080/stat |
| Entrada RTMP para OBS | `rtmp://localhost:1935/live` |

## Emisión desde OBS

En OBS, abre **Ajustes → Emisión** y selecciona servicio personalizado:

- Servidor: `rtmp://localhost:1935/live`
- Clave de emisión: la clave privada que muestra Creator Studio para el canal.

La aplicación valida la clave y publica el directo con el nombre público del canal. El reproductor web consume el HLS generado por nginx-rtmp.

Para demostrar el requisito de varias fuentes simultáneas, crea una escena de OBS con, por ejemplo, captura de pantalla, webcam y una fuente de navegador o móvil. Añade el grafismo del proyecto como fuente de navegador:

`http://localhost:8080/overlay/<slug-del-canal>`

El grafismo es transparente y se actualiza con los datos del canal.

## VOD y grabaciones

nginx-rtmp graba las emisiones en `www/writable/recordings`. Al terminar una emisión, la aplicación registra la grabación y la procesa con FFmpeg para publicarla en el catálogo VOD.

Los vídeos subidos desde Creator Studio se convierten a HLS adaptativo. El tamaño máximo configurado es 256 MB.

Los segmentos HLS de directos se guardan en `docker-compose/streaming/hls` y se sirven mediante `/hls/`.

## Publicación en redes sociales (restream)

En Creator Studio, inicia sesión en el canal y configura la URL RTMP completa del destino (servidor + clave), por ejemplo la URL proporcionada por YouTube Live. Al comenzar la siguiente emisión, nginx-rtmp reenviará una copia del flujo.

No incluyas una clave real de YouTube/Twitch en documentación ni en capturas de la entrega.

## Base de datos

En el primer arranque, la imagen oficial de MySQL crea automáticamente la base de datos `lvul_db` y el usuario configurado en el archivo `.env`, porque el volumen `mysql_data` está vacío.

Después, las migraciones de CodeIgniter crean las tablas y `LevelUpSeeder` carga los canales de demostración y el VOD de prueba.

Credenciales locales por defecto:
- Base de datos: `lvul_db`
- Usuario: `lvdbadmin`
- Contraseña: `lvdbpass`
- phpMyAdmin: http://localhost:8081

Los valores pueden modificarse en `.env` y deben coincidir con `www/.env`. Si cambias las credenciales después de inicializar MySQL, recuerda que las variables `MYSQL_*` no reconfiguran un volumen que ya contiene datos.

## Comandos útiles

```powershell
# Estado de los servicios
docker compose ps

# Logs de todos los servicios
docker compose logs -f

# Logs de streaming
docker compose logs -f streaming

# Comprobar FFmpeg dentro del contenedor PHP
docker compose exec app ffmpeg -version

# Ejecutar migraciones y datos de demostración
docker compose exec app php spark migrate
docker compose exec app php spark db:seed LevelUpSeeder

# Detener los servicios (conserva la base de datos)
docker compose down
```

### Reinicializar la base de datos desde cero

**Atención:** este procedimiento elimina permanentemente el volumen MySQL y todos sus datos locales. Úsalo solo si quieres empezar de cero.

```powershell
docker compose down -v
.\setup.ps1
```

## Solución de problemas

- Si Docker informa de un error de virtualización, activa AMD SVM en la BIOS/UEFI y comprueba que WSL2/virtualización están habilitados en Windows.
- Si MySQL todavía está iniciándose, espera a que `docker compose ps` muestre el servicio `mysql` como `healthy`.
- Si cambias `.env` después de crear el volumen MySQL, las credenciales del usuario existente no cambian automáticamente.
- Si el directo no aparece inmediatamente, espera unos segundos a que se actualice el estado HLS y revisa `docker compose logs streaming`.
- Si el VOD no aparece tras finalizar la emisión, revisa `docker compose logs app` y `www/writable/logs`.

## Estructura principal

- `Dockerfile`: PHP-FPM, extensiones y FFmpeg.
- `docker-compose.yaml`: PHP, MySQL, phpMyAdmin, Nginx y nginx-rtmp.
- `docker-compose/streaming/nginx.conf`: entrada RTMP, HLS, grabación y callbacks.
- `docker-compose/streaming/scripts/restream.sh`: reenvío a destinos RTMP externos.
- `www/app`: aplicación CodeIgniter, controladores, modelos, migraciones y seeder.
- `www/public`: frontend, recursos y VOD de demostración.
- `www/writable`: grabaciones y archivos temporales de procesamiento.

## Nota sobre el entorno

Este paquete está preparado para desarrollo y demostración local. No es una configuración endurecida para desplegar un servicio público en Internet.
