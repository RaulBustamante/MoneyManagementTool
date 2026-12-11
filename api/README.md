# API de Solvencia

Laravel 13 sobre PHP 8.4. Es la fuente de verdad del dinero: partida doble en centavos enteros, el cálculo del Libre y el acceso con segundo factor obligatorio. Las decisiones están en [ARCHITECTURE.md](../docs/plan/ARCHITECTURE.md) y las reglas en [REQUIREMENTS.md](../docs/plan/REQUIREMENTS.md).

## Dónde está cada cosa

| Pieza | Ruta | Para qué |
|---|---|---|
| Modelo | `app/Models`, `database/migrations` | Libros, cuentas con capital, categorías, transacciones y asientos, deudas, agenda, apartados, ciclos y prestaciones. Campos sensibles cifrados |
| Aislamiento | `app/Models/Scopes`, `app/Policies` | Cada usuario solo ve sus libros (D-05) |
| Registro de transacciones | `app/Services/Transactions/TransactionService.php` | Asientos que suman cero, idempotencia y anulación (RN-01, RN-18) |
| Hechos a asientos | `app/Services/Transactions/TransactionComposer.php` | Gasto, tarjeta, meses sin intereses, nómina, préstamos, retiro de dueño, IVA y USD |
| Libre | `app/Services/FreeMoney/FreeMoneyCalculator.php` | RN-02, con su desglose |
| Tarjetas | `app/Services/Cards` | Reserva por tarjeta, estado de cuenta, cargos y mensualidades |
| Ciclo | `app/Services/Cycles/PayCycleService.php` | De cobro a cobro (RN-09, RN-20) |
| Acceso | `app/Actions/Fortify`, `app/Http/Middleware` | Invitación, 2FA obligatorio, límite de intentos y cabeceras |

## Correr y probar

```bash
php artisan migrate          # base "solvencia" del MySQL local
php artisan serve            # http://127.0.0.1:8000
php vendor/bin/pest          # pruebas contra "solvencia_test" (MySQL debe estar arriba)
php vendor/bin/pint --test   # estilo
php artisan solvencia:invite persona@example.com   # invitación de un solo uso
```

Las pruebas usan datos sintéticos (`tests/Support/Scenario.php`) y corren contra una base real: MariaDB local o, para no levantar MySQL, SQLite en memoria (`DB_CONNECTION=sqlite DB_DATABASE=:memory:`). El CI las repite contra MySQL 8.0, el del servidor, y 8.4.
