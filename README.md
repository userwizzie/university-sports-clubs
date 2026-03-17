# University Sports Clubs Digital Hub

A lightweight PHP + SQLite system for managing badminton club operations:
- Player registration with student ID validation, preferred play times, and membership fee tracking
- Tournament setup with single-elimination and round-robin fixture generation, match scheduling, results, and leaderboards
- Equipment inventory with borrow/return logging and low-stock alerts
- Dashboard analytics for attendance, player performance, upcoming matches, and operational visibility
- Community tools for club events, attendance records, discussion posts, and highlight links

## Project Structure

- `index.php` - frontend interface
- `api/bootstrap.php` - database bootstrap and shared helpers
- `api/players.php` - player profiles, verification, payments, and match history
- `api/tournaments.php` - tournament creation, entries, fixtures, scheduling, leaderboards, and results
- `api/inventory.php` - equipment stock, borrow/return logging, and alerts
- `api/dashboard.php` - analytics, upcoming activity, and integration status
- `api/community.php` - events, attendance, discussion posts, and gallery links
- `assets/css/styles.css` - application styling
- `assets/js/app.js` - frontend logic
- `data/` - SQLite database location (`sports_hub.sqlite` is auto-created)

## Run with XAMPP Apache

1. Copy/keep the folder under `c:\xampp\htdocs\`.
2. Start Apache from XAMPP Control Panel.
3. Open:
   - `http://localhost/University%20sports%20clubs/`

The SQLite database is automatically created on first request.

## Current Integration Boundaries

- Student portal authentication is represented as a readiness item only; it needs university SSO or portal API credentials.
- Payment processing is represented as fee tracking inside the app; real card or mobile-money payments need a payment gateway integration.
- Match reminders are available as in-app schedule reminders on the dashboard; email, SMS, or mobile push notifications need external services.
- Double-elimination tournaments are modeled in the data layer, but automated losers-bracket generation is not implemented yet.

## Optional Quick Test Server (without Apache)

From PowerShell:

```powershell
Set-Location 'c:\xampp\htdocs\University sports clubs'
& 'c:\xampp\php\php.exe' -S 127.0.0.1:8089 -t .
```

Then open `http://127.0.0.1:8089/`.
