# IkasFabrika Eskariak — notas para agentes

- Laravel 13 + Blade, MariaDB en producción (Docker Compose), SQLite en memoria para tests.
- TODA la interfaz en euskera. Nombres de dominio en euskera (eskaria, saila, egoera, oharra, eranskina...).
- No inventar datos: los únicos sailak reales están en `database/seeders/SailakSeeder.php`. Las estazioak se gestionan desde la app.
- Lógica en `app/Services/EskariaZerbitzua.php`, permisos en `app/Policies/EskariaPolicy.php`, transiciones en `app/Enums/Egoera.php`.
- Antes de terminar: `php artisan test` y `vendor/bin/pint --test`.
