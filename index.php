<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Sports Clubs Digital Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="assets/logo.svg">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="ambient-shape ambient-shape-a"></div>
    <div class="ambient-shape ambient-shape-b"></div>

    <header class="hero">
        <p class="hero-kicker">University Sports Clubs</p>
        <h1>Digital Hub for Badminton Management</h1>
        <p class="hero-subtitle">Member verification, fixtures, attendance, equipment, and community updates in one operational hub.</p>
    </header>

    <main class="layout">
        <nav class="tabs" aria-label="Main sections">
            <button class="tab-button active" data-tab="dashboard">Dashboard</button>
            <button class="tab-button" data-tab="players">Players</button>
            <button class="tab-button" data-tab="tournaments">Tournaments</button>
            <button class="tab-button" data-tab="inventory">Equipment</button>
            <button class="tab-button" data-tab="community">Community</button>
        </nav>

        <section class="tab-panel active" id="dashboard">
            <div class="card-grid stat-grid" id="statsGrid"></div>
            <div class="card-grid analytics-grid">
                <article class="card">
                    <h2>Performance Leaders</h2>
                    <ul id="leaderboardList" class="list"></ul>
                </article>
                <article class="card">
                    <h2>Upcoming Matches</h2>
                    <ul id="upcomingMatchesList" class="list"></ul>
                </article>
                <article class="card">
                    <h2>Upcoming Club Events</h2>
                    <ul id="upcomingEventsList" class="list"></ul>
                </article>
                <article class="card">
                    <h2>Integration Readiness</h2>
                    <ul id="integrationList" class="list"></ul>
                </article>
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
            <div class="card-grid player-grid">
                <article class="card">
                    <h2>Register Player</h2>
                    <form id="playerForm" class="form-stack">
                        <input name="full_name" placeholder="Full name" required>
                        <input name="email" type="email" placeholder="Email" required>
                        <input name="student_id" placeholder="Student ID" required>
                        <input name="phone" placeholder="Phone (optional)">
                        <select name="skill_level">
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                        <input name="preferred_play_times" placeholder="Preferred playing times">
                        <input name="membership_fee_amount" type="number" min="0" step="0.01" placeholder="Membership fee amount" value="25">
                        <input name="membership_fee_paid" type="number" min="0" step="0.01" placeholder="Initial fee paid" value="0">
                        <button type="submit">Add Player</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Membership Fees</h2>
                    <form id="paymentForm" class="form-stack">
                        <select name="player_id" id="paymentPlayerSelect" required></select>
                        <input name="amount" type="number" min="0.01" step="0.01" placeholder="Amount received" required>
                        <button type="submit">Record Payment</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Match History</h2>
                    <form id="playerHistoryForm" class="form-inline">
                        <select id="historyPlayerSelect" required></select>
                        <button type="submit">Load History</button>
                    </form>
                    <ul id="playerHistoryList" class="list"></ul>
                </article>

                <article class="card wide-card">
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
                        <select name="format">
                            <option value="Single Elimination">Single Elimination</option>
                            <option value="Round Robin">Round Robin</option>
                            <option value="Double Elimination">Double Elimination</option>
                        </select>
                        <input name="venue" placeholder="Venue or hall">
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
                    <h2>Fixture Generation</h2>
                    <form id="bracketGenerateForm" class="form-inline">
                        <select name="tournament_id" id="generateTournamentSelect" required></select>
                        <button type="submit">Generate Fixtures</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Schedule Matches</h2>
                    <form id="scheduleForm" class="form-stack compact-form">
                        <select name="tournament_id" id="scheduleTournamentSelect" required></select>
                        <select name="match_id" id="scheduleMatchSelect" required></select>
                        <input name="scheduled_at" type="datetime-local" required>
                        <input name="court_name" placeholder="Court / Hall">
                        <button type="submit">Save Schedule</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Live Results</h2>
                    <form id="resultForm" class="form-stack compact-form">
                        <select name="tournament_id" id="resultTournamentSelect" required></select>
                        <select name="match_id" id="resultMatchSelect" required></select>
                        <select name="winner_id" id="resultWinnerSelect" required></select>
                        <input name="rally_length" type="number" min="1" placeholder="Average rally length (shots)">
                        <button type="submit">Record Match Result</button>
                    </form>
                </article>

                <article class="card wide-card">
                    <h2>Tournament List</h2>
                    <ul id="tournamentList" class="list"></ul>
                </article>

                <article class="card wide-card">
                    <h2>Bracket / Leaderboard View</h2>
                    <form id="bracketViewForm" class="form-inline">
                        <select id="bracketViewTournamentSelect" required></select>
                        <button type="submit">Load View</button>
                    </form>
                    <p id="bracketSummary" class="section-note muted"></p>
                    <ul id="tournamentLeaderboardList" class="list leaderboard-strip"></ul>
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
                        <input name="reorder_level" type="number" min="0" placeholder="Low-stock alert level" value="3">
                        <input name="condition_status" placeholder="Condition (Good/Fair/New)">
                        <input name="storage_location" placeholder="Storage location">
                        <button type="submit">Add Item</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Issue / Return Gear</h2>
                    <form id="equipmentAdjustForm" class="form-stack">
                        <select name="equipment_id" id="adjustEquipmentSelect" required></select>
                        <select name="player_id" id="borrowPlayerSelect"></select>
                        <input name="borrower_name" placeholder="Borrower name (optional)">
                        <select name="adjustment_type">
                            <option value="issue">Issue</option>
                            <option value="return">Return</option>
                        </select>
                        <input name="quantity_change" type="number" min="1" placeholder="Quantity" required>
                        <input name="due_back_at" type="datetime-local">
                        <input name="note" placeholder="Note (optional)">
                        <button type="submit">Update Stock</button>
                    </form>
                </article>
            </div>

            <article class="card">
                <h2>Inventory Snapshot</h2>
                <ul id="equipmentList" class="list"></ul>
            </article>

            <article class="card">
                <h2>Borrow / Return Log</h2>
                <ul id="equipmentLogList" class="list"></ul>
            </article>
        </section>

        <section class="tab-panel" id="community">
            <div class="card-grid community-grid">
                <article class="card">
                    <h2>Add Club Event</h2>
                    <form id="eventForm" class="form-stack">
                        <input name="title" placeholder="Event title" required>
                        <select name="event_type">
                            <option value="Training">Training</option>
                            <option value="Tournament">Tournament</option>
                            <option value="Social">Social</option>
                        </select>
                        <input name="start_at" type="datetime-local" required>
                        <input name="location" placeholder="Location">
                        <input name="details" placeholder="Details or agenda">
                        <button type="submit">Create Event</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Attendance Tracking</h2>
                    <form id="attendanceForm" class="form-stack">
                        <select name="event_id" id="attendanceEventSelect" required></select>
                        <select name="player_id" id="attendancePlayerSelect" required></select>
                        <select name="attendance_status">
                            <option value="Present">Present</option>
                            <option value="Late">Late</option>
                            <option value="Absent">Absent</option>
                        </select>
                        <button type="submit">Save Attendance</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Discussion Board</h2>
                    <form id="discussionForm" class="form-stack">
                        <input name="author_name" placeholder="Author" required>
                        <input name="title" placeholder="Post title" required>
                        <textarea name="body" placeholder="Message" rows="4" required></textarea>
                        <button type="submit">Publish Update</button>
                    </form>
                </article>

                <article class="card">
                    <h2>Highlights Gallery</h2>
                    <form id="galleryForm" class="form-stack">
                        <input name="title" placeholder="Title" required>
                        <input name="media_url" type="url" placeholder="Media URL" required>
                        <select name="media_type">
                            <option value="Photo">Photo</option>
                            <option value="Video">Video</option>
                        </select>
                        <button type="submit">Add Highlight</button>
                    </form>
                </article>

                <article class="card wide-card">
                    <h2>Event Calendar</h2>
                    <ul id="eventList" class="list"></ul>
                </article>

                <article class="card wide-card">
                    <h2>Discussion Feed</h2>
                    <ul id="discussionList" class="list"></ul>
                </article>

                <article class="card wide-card">
                    <h2>Highlight Reel</h2>
                    <ul id="galleryList" class="list"></ul>
                </article>

                <article class="card wide-card">
                    <h2>Attendance Snapshot</h2>
                    <ul id="attendanceList" class="list"></ul>
                </article>
            </div>
        </section>
    </main>

    <aside id="toast" class="toast" aria-live="polite"></aside>

    <script src="assets/js/app.js"></script>
</body>
</html>
