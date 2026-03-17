# University Sports Clubs Digital Hub

A lightweight PHP + SQLite system for managing badminton club operations:
- Player registration
- Tournament setup and bracket progression
- Equipment inventory and issue/return tracking
- Dashboard summaries and low-stock visibility

## Project Structure

- `index.php` - frontend interface
- `api/bootstrap.php` - database bootstrap and shared helpers
- `api/players.php` - player CRUD (list/create)
- `api/tournaments.php` - tournament creation, entries, brackets, and match results
- `api/inventory.php` - equipment stock and adjustments
- `api/dashboard.php` - summary metrics and activity feed
- `assets/css/styles.css` - application styling
- `assets/js/app.js` - frontend logic
- `data/` - SQLite database location (`sports_hub.sqlite` is auto-created)

## Run with XAMPP Apache

1. Copy/keep the folder under `c:\xampp\htdocs\`.
2. Start Apache from XAMPP Control Panel.
3. Open:
   - `http://localhost/University%20sports%20clubs/`

The SQLite database is automatically created on first request.

## Optional Quick Test Server (without Apache)

From PowerShell:

```powershell
Set-Location 'c:\xampp\htdocs\University sports clubs'
& 'c:\xampp\php\php.exe' -S 127.0.0.1:8089 -t .
```

Then open `http://127.0.0.1:8089/`.
