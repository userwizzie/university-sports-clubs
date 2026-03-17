<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Sports Clubs Digital Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="ambient-shape ambient-shape-a"></div>
    <div class="ambient-shape ambient-shape-b"></div>

    <header class="hero">
        <p class="hero-kicker">University Sports Clubs</p>
        <h1>Digital Hub for Badminton Management</h1>
        <p class="hero-subtitle">One place for player registration, tournament brackets, and equipment control.</p>
    </header>

    <main class="layout">
        <nav class="tabs" aria-label="Main sections">
            <button class="tab-button active" data-tab="dashboard">Dashboard</button>
            <button class="tab-button" data-tab="players">Players</button>
            <button class="tab-button" data-tab="tournaments">Tournaments</button>
            <button class="tab-button" data-tab="inventory">Equipment</button>
        </nav>

        <section class="tab-panel active" id="dashboard">
            <div class="card-grid stat-grid" id="statsGrid"></div>
            <div class="card-grid split-grid">
                <article class="card">
                    <h2>Low Stock Alerts</h2>
                    <ul id="lowStockList" class="list"></ul>
                </article>
                <article class="card">
                    <h2>Recent Equipment Activity</h2>
                    <ul id="equipmentActivityList" class="list"></ul>
                </article>
            </div>
        </section>

        <section class="tab-panel" id="players">
            <div class="card-grid split-grid">
                <article class="card">
                    <h2>Register Player</h2>
                    <form id="playerForm" class="form-stack">
                        <input name="full_name" placeholder="Full name" required>
                        <input name="email" type="email" placeholder="Email" required>
                        <input name="phone" placeholder="Phone (optional)">
                        <select name="skill_level">
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                        <button type="submit">Add Player</button>
                    </form>
                </article>
                <article class="card">
                    <h2>Player Directory</h2>
                    <ul id="playerList" class="list"></ul>
                </article>
            </div>
        </section>

        <section class="tab-panel" id="tournaments">
            <div class="card-grid tournament-grid">
                <article class="card">
                    <h2>Create Tournament</h2>
                    <form id="tournamentForm" class="form-stack">
                        <input name="name" placeholder="Tournament name" required>
                        <input name="event_date" type="date" required>
                        <button type="submit">Create Tournament</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Register Player to Tournament</h2>
                    <form id="entryForm" class="form-stack">
                        <select name="tournament_id" id="entryTournamentSelect" required></select>
                        <select name="player_id" id="entryPlayerSelect" required></select>
                        <input name="seed" type="number" min="1" placeholder="Seed (optional)">
                        <button type="submit">Register Entry</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Bracket Actions</h2>
                    <form id="bracketGenerateForm" class="form-inline">
                        <select name="tournament_id" id="generateTournamentSelect" required></select>
                        <button type="submit">Generate Bracket</button>
                    </form>

                    <form id="resultForm" class="form-stack compact-form">
                        <select name="tournament_id" id="resultTournamentSelect" required></select>
                        <select name="match_id" id="resultMatchSelect" required></select>
                        <select name="winner_id" id="resultWinnerSelect" required></select>
                        <button type="submit">Record Match Result</button>
                    </form>
                </article>

                <article class="card wide-card">
                    <h2>Tournament List</h2>
                    <ul id="tournamentList" class="list"></ul>
                </article>

                <article class="card wide-card">
                    <h2>Bracket View</h2>
                    <form id="bracketViewForm" class="form-inline">
                        <select id="bracketViewTournamentSelect" required></select>
                        <button type="submit">Load Bracket</button>
                    </form>
                    <div id="bracketContainer" class="bracket"></div>
                </article>
            </div>
        </section>

        <section class="tab-panel" id="inventory">
            <div class="card-grid split-grid">
                <article class="card">
                    <h2>Add Equipment</h2>
                    <form id="equipmentForm" class="form-stack">
                        <input name="item_name" placeholder="Item name" required>
                        <input name="category" placeholder="Category" required>
                        <input name="total_quantity" type="number" min="0" placeholder="Total quantity" required>
                        <input name="condition_status" placeholder="Condition (Good/Fair/New)">
                        <input name="storage_location" placeholder="Storage location">
                        <button type="submit">Add Item</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Issue / Return Gear</h2>
                    <form id="equipmentAdjustForm" class="form-stack">
                        <select name="equipment_id" id="adjustEquipmentSelect" required></select>
                        <select name="adjustment_type">
                            <option value="issue">Issue</option>
                            <option value="return">Return</option>
                        </select>
                        <input name="quantity_change" type="number" min="1" placeholder="Quantity" required>
                        <input name="note" placeholder="Note (optional)">
                        <button type="submit">Update Stock</button>
                    </form>
                </article>
            </div>

            <article class="card">
                <h2>Inventory Snapshot</h2>
                <ul id="equipmentList" class="list"></ul>
            </article>
        </section>
    </main>

    <aside id="toast" class="toast" aria-live="polite"></aside>

    <script src="assets/js/app.js"></script>
</body>
</html>
