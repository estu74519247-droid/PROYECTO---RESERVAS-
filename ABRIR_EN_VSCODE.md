# Abrir PrimeLab con XAMPP y PHP Server de Visual Studio Code

## Opción recomendada: PHP Server de VS Code

1. Inicia **MySQL** desde el panel de XAMPP. No es necesario iniciar Apache en esta opción.
2. En VS Code selecciona **Archivo → Abrir carpeta** y abre exactamente:
   `C:\xampp\htdocs\PROYECTO---RESERVAS-`
3. La extensión **PHP Server** (`brapifra.phpserver`) ya está instalada en este equipo. Si VS Code lo solicita, permite la configuración de esta carpeta de confianza.
4. Abre `index.php`, pulsa **Ctrl+Shift+P** y ejecuta **PHP Server: Serve project**.
5. Visita **http://127.0.0.1:8000/**.

Se configuraron el PHP y el `php.ini` de XAMPP en `.vscode/settings.json`. `router.php` conserva las direcciones como `registro.html`, `login_paciente.php`, `panel.php` y `consulta_dni.php`, porque el servidor integrado de PHP no interpreta `.htaccess`. También evita publicar `app/`, `.git/`, la configuración y los archivos de datos desde este servidor.

Para detenerlo: **PHP Server: Stop server**. Después de cambiar la configuración: **PHP Server: Reload server**. No utilices **Open file in browser** sobre archivos internos de `app/`: entra siempre por la raíz de la web.

Alternativa en VS Code: **Terminal → Ejecutar tarea → PrimeLab: iniciar servidor PHP**. No ejecutes la tarea y la extensión a la vez: ambos usan el puerto 8000. Si el puerto está ocupado, detén el servidor anterior o cambia `phpserver.port` y el puerto de la tarea.

## Opción XAMPP con Apache

1. Inicia **Apache y MySQL** en el panel de XAMPP.
2. Abre **http://localhost:8080/PROYECTO---RESERVAS-/**.

En este equipo Apache está configurado en **8080**, no en 80. Ya están habilitados `mod_rewrite` y `AllowOverride All`; Apache utiliza el `.htaccess` existente. No se modificó la configuración global de XAMPP.

## Arranque manual desde PowerShell

Dentro de la carpeta del proyecto:

```powershell
& C:\xampp\php\php.exe -c C:\xampp\php\php.ini -S 127.0.0.1:8000 -t . router.php
```

Detén el servidor con **Ctrl+C**. MySQL debe seguir abierto desde XAMPP para iniciar sesión, reservar y consultar la base de datos. El sistema conserva su detección automática de puerto y su configuración actual; no se reimportó ni se borró ninguna base.

**No uses Go Live / Live Server**: no ejecuta PHP. La API Node.js es opcional y puede conservar su puerto 3000, sin competir con el servidor PHP del puerto 8000.

El servidor integrado de PHP es solo para desarrollo local, no para producción.

## Comprobación realizada

**27/27 pruebas HTTP aprobadas**: páginas públicas, CSS/JS/imágenes, rutas PHP, redirecciones sin autenticar, validación del formulario y bloqueo de archivos internos en el servidor de desarrollo. La configuración global de Apache pasó su comprobación de sintaxis. No se probó una reserva ni un inicio de sesión con MySQL apagado; no se modificaron datos.

Para repetir las pruebas (crean y detienen su propio servidor temporal):

```powershell
& C:\xampp\php\php.exe tests/probar_servidor.php
```
