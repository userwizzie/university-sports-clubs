const state = {
    players: [],
    tournaments: [],
    equipment: [],
    equipmentLogs: [],
    events: [],
    posts: [],
    gallery: [],
    attendance: [],
    bracketMatches: [],
    scheduleMatches: [],
    lastReminderMatchId: null,
};

const elements = {
    statsGrid: document.getElementById('statsGrid'),
    leaderboardList: document.getElementById('leaderboardList'),
    upcomingMatchesList: document.getElementById('upcomingMatchesList'),
    upcomingEventsList: document.getElementById('upcomingEventsList'),
    integrationList: document.getElementById('integrationList'),
    lowStockList: document.getElementById('lowStockList'),
    equipmentActivityList: document.getElementById('equipmentActivityList'),

    playerList: document.getElementById('playerList'),
    playerHistoryList: document.getElementById('playerHistoryList'),
    tournamentList: document.getElementById('tournamentList'),
    tournamentLeaderboardList: document.getElementById('tournamentLeaderboardList'),
    equipmentList: document.getElementById('equipmentList'),
    equipmentLogList: document.getElementById('equipmentLogList'),
    eventList: document.getElementById('eventList'),
    discussionList: document.getElementById('discussionList'),
    galleryList: document.getElementById('galleryList'),
    attendanceList: document.getElementById('attendanceList'),
    bracketContainer: document.getElementById('bracketContainer'),
    bracketSummary: document.getElementById('bracketSummary'),
    toast: document.getElementById('toast'),

    entryTournamentSelect: document.getElementById('entryTournamentSelect'),
    entryPlayerSelect: document.getElementById('entryPlayerSelect'),
    generateTournamentSelect: document.getElementById('generateTournamentSelect'),
    scheduleTournamentSelect: document.getElementById('scheduleTournamentSelect'),
    scheduleMatchSelect: document.getElementById('scheduleMatchSelect'),
    resultTournamentSelect: document.getElementById('resultTournamentSelect'),
    resultMatchSelect: document.getElementById('resultMatchSelect'),
    resultWinnerSelect: document.getElementById('resultWinnerSelect'),
    bracketViewTournamentSelect: document.getElementById('bracketViewTournamentSelect'),
    adjustEquipmentSelect: document.getElementById('adjustEquipmentSelect'),
    paymentPlayerSelect: document.getElementById('paymentPlayerSelect'),
    historyPlayerSelect: document.getElementById('historyPlayerSelect'),
    borrowPlayerSelect: document.getElementById('borrowPlayerSelect'),
    attendancePlayerSelect: document.getElementById('attendancePlayerSelect'),
    attendanceEventSelect: document.getElementById('attendanceEventSelect'),

    playerForm: document.getElementById('playerForm'),
    paymentForm: document.getElementById('paymentForm'),
    playerHistoryForm: document.getElementById('playerHistoryForm'),
    tournamentForm: document.getElementById('tournamentForm'),
    entryForm: document.getElementById('entryForm'),
    bracketGenerateForm: document.getElementById('bracketGenerateForm'),
    scheduleForm: document.getElementById('scheduleForm'),
    resultForm: document.getElementById('resultForm'),
    bracketViewForm: document.getElementById('bracketViewForm'),
    equipmentForm: document.getElementById('equipmentForm'),
    equipmentAdjustForm: document.getElementById('equipmentAdjustForm'),
    eventForm: document.getElementById('eventForm'),
    attendanceForm: document.getElementById('attendanceForm'),
    discussionForm: document.getElementById('discussionForm'),
    galleryForm: document.getElementById('galleryForm'),
};

async function apiGet(url) {
    const response = await fetch(url);
    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.error || 'Request failed');
    }

    return data;
}

async function apiPost(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });

    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.error || 'Request failed');
    }

    return data;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function formatDateTime(value) {
    if (!value) {
        return 'Not scheduled';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleString([], {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function showToast(message, isError = false) {
    elements.toast.textContent = message;
    elements.toast.classList.add('show');
    elements.toast.classList.toggle('error', isError);

    setTimeout(() => {
        elements.toast.classList.remove('show');
        elements.toast.classList.remove('error');
    }, 2600);
}

function createListItem(html) {
    const li = document.createElement('li');
    li.className = 'list-item';
    li.innerHTML = html;
    return li;
}

function renderStats(summary) {
    elements.statsGrid.innerHTML = '';
    const cards = [
        ['Members', summary.player_count],
        ['Verified IDs', summary.verified_player_count],
        ['Tournaments', summary.tournament_count],
        ['Active Tournaments', summary.active_tournaments],
        ['Outstanding Fees', `$${summary.outstanding_fees}`],
        ['Attendance Rate', `${summary.attendance_rate}%`],
        ['Gear Available', summary.equipment_available],
    ];

    cards.forEach(([label, value]) => {
        const card = document.createElement('article');
        card.className = 'stat';
        card.innerHTML = `<div class="stat-label">${escapeHtml(label)}</div><div class="stat-value">${escapeHtml(value)}</div>`;
        elements.statsGrid.appendChild(card);
    });
}

function renderSimpleList(target, items, mapFn, emptyMessage) {
    target.innerHTML = '';
    if (!items.length) {
        target.appendChild(createListItem(`<span class="muted">${escapeHtml(emptyMessage)}</span>`));
        return;
    }

    items.forEach((item) => {
        target.appendChild(createListItem(mapFn(item)));
    });
}

function renderDashboard(data) {
    renderStats(data.summary);

    renderSimpleList(
        elements.leaderboardList,
        data.leaderboard,
        (entry) => {
            const ratio = entry.win_ratio === null ? 'n/a' : entry.win_ratio;
            const rally = entry.average_rally_length === null ? 'n/a' : entry.average_rally_length;
            return `<strong>${escapeHtml(entry.full_name)}</strong><br><span class="muted">${entry.wins}W / ${entry.losses}L | Ratio ${escapeHtml(ratio)} | Avg rally ${escapeHtml(rally)}</span>`;
        },
        'No match analytics yet.'
    );

    renderSimpleList(
        elements.upcomingMatchesList,
        data.upcoming_matches,
        (match) => `<strong>${escapeHtml(match.tournament_name)}</strong><br>${escapeHtml(match.player1_name || 'TBD')} vs ${escapeHtml(match.player2_name || 'TBD')}<br><span class="muted">${escapeHtml(formatDateTime(match.scheduled_at))}${match.court_name ? ' | ' + escapeHtml(match.court_name) : ''}</span>`,
        'No scheduled matches yet.'
    );

    renderSimpleList(
        elements.upcomingEventsList,
        data.upcoming_events,
        (event) => `<strong>${escapeHtml(event.title)}</strong> <span class="pill">${escapeHtml(event.event_type)}</span><br><span class="muted">${escapeHtml(formatDateTime(event.start_at))}${event.location ? ' | ' + escapeHtml(event.location) : ''}</span>`,
        'No club events scheduled.'
    );

    renderSimpleList(
        elements.integrationList,
        data.integrations,
        (item) => `<strong>${escapeHtml(item.name)}</strong><br><span class="muted">${escapeHtml(item.status)}</span>`,
        'No integrations configured.'
    );

    renderSimpleList(
        elements.lowStockList,
        data.low_stock,
        (item) => `<strong>${escapeHtml(item.item_name)}</strong><br><span class="muted">${item.available_quantity}/${item.total_quantity} available | alert at ${item.reorder_level}</span>`,
        'No low stock alerts.'
    );

    renderSimpleList(
        elements.equipmentActivityList,
        data.recent_equipment_activity,
        (log) => {
            const sign = log.quantity_change > 0 ? '+' : '';
            const borrower = log.borrower_name ? `<br><span class="muted">Borrower: ${escapeHtml(log.borrower_name)}</span>` : '';
            const note = log.note ? `<br><span class="muted">${escapeHtml(log.note)}</span>` : '';
            return `<strong>${escapeHtml(log.item_name)}</strong> <span class="muted">(${escapeHtml(log.action_type)})</span><br>${sign}${log.quantity_change} units${borrower}${note}`;
        },
        'No equipment activity yet.'
    );

    const urgentMatch = data.upcoming_matches.find((match) => {
        const scheduled = new Date(match.scheduled_at).getTime();
        const delta = scheduled - Date.now();
        return delta > 0 && delta <= 24 * 60 * 60 * 1000;
    });

    if (urgentMatch && state.lastReminderMatchId !== urgentMatch.id) {
        state.lastReminderMatchId = urgentMatch.id;
        showToast(`Upcoming match: ${urgentMatch.player1_name || 'TBD'} vs ${urgentMatch.player2_name || 'TBD'} at ${formatDateTime(urgentMatch.scheduled_at)}`);
    }
}

function renderPlayers() {
    renderSimpleList(
        elements.playerList,
        state.players,
        (player) => {
            const statusClass = player.membership_status === 'Paid' ? 'pill' : player.membership_status === 'Partial' ? 'pill warn' : 'pill danger';
            const verification = player.student_verified ? '<span class="pill">Verified ID</span>' : '<span class="pill danger">Unverified</span>';
            const history = `${player.wins}W / ${player.losses}L in ${player.matches_played} matches`;
            const fees = `$${Number(player.membership_fee_paid).toFixed(2)} / $${Number(player.membership_fee_amount).toFixed(2)}`;
            const preferred = player.preferred_play_times || 'Not set';
            const rally = player.average_rally_length === null ? 'n/a' : player.average_rally_length;
            return `<strong>${escapeHtml(player.full_name)}</strong> ${verification} <span class="${statusClass}">${escapeHtml(player.membership_status)}</span><br><span class="muted">${escapeHtml(player.student_id)} | ${escapeHtml(player.email)}${player.phone ? ' | ' + escapeHtml(player.phone) : ''}</span><br><span class="muted">${escapeHtml(player.skill_level)} | Preferred: ${escapeHtml(preferred)}</span><br><span class="muted">Fees: ${fees} | ${history} | Avg rally ${escapeHtml(rally)} | Attendance ${player.attendance_count}</span>`;
        },
        'No players registered yet.'
    );
}

function renderPlayerHistory(history) {
    renderSimpleList(
        elements.playerHistoryList,
        history,
        (match) => {
            const winner = match.winner_name ? `Winner: ${escapeHtml(match.winner_name)}` : 'Winner pending';
            return `<strong>${escapeHtml(match.tournament_name)}</strong> <span class="pill">${escapeHtml(match.tournament_format)}</span><br>${escapeHtml(match.player1_name || 'TBD')} vs ${escapeHtml(match.player2_name || 'TBD')}<br><span class="muted">${escapeHtml(match.bracket_stage)} Round ${match.round_number}, Match ${match.match_number} | ${escapeHtml(match.status)}</span><br><span class="muted">${escapeHtml(formatDateTime(match.scheduled_at))}${match.court_name ? ' | ' + escapeHtml(match.court_name) : ''}</span><br><span class="muted">${winner}${match.rally_length ? ' | Avg rally ' + escapeHtml(match.rally_length) : ''}</span>`;
        },
        'Select a player to view match history.'
    );
}

function renderTournaments() {
    renderSimpleList(
        elements.tournamentList,
        state.tournaments,
        (tournament) => `<strong>${escapeHtml(tournament.name)}</strong> <span class="pill">${escapeHtml(tournament.format)}</span><br><span class="muted">${escapeHtml(tournament.event_date)}${tournament.venue ? ' | ' + escapeHtml(tournament.venue) : ''}</span><br><span class="muted">${escapeHtml(tournament.status)} | ${tournament.participant_count} players | ${tournament.match_count} matches | ${tournament.scheduled_match_count} scheduled</span>`,
        'No tournaments created yet.'
    );
}

function renderEquipment() {
    renderSimpleList(
        elements.equipmentList,
        state.equipment,
        (item) => `<strong>${escapeHtml(item.item_name)}</strong> <span class="pill">${escapeHtml(item.category)}</span><br><span class="muted">${item.available_quantity}/${item.total_quantity} available | Alert at ${item.reorder_level}</span><br><span class="muted">${escapeHtml(item.condition_status)} | ${escapeHtml(item.storage_location || 'No location')}</span>`,
        'No equipment items added yet.'
    );

    renderSimpleList(
        elements.equipmentLogList,
        state.equipmentLogs,
        (log) => {
            const actor = log.player_name || log.borrower_name || 'Club desk';
            return `<strong>${escapeHtml(log.item_name)}</strong> <span class="pill">${escapeHtml(log.action_type)}</span><br><span class="muted">${log.quantity_change} units | ${escapeHtml(actor)}</span><br><span class="muted">${escapeHtml(formatDateTime(log.due_back_at))}</span>${log.note ? `<br><span class="muted">${escapeHtml(log.note)}</span>` : ''}`;
        },
        'No borrow or return activity yet.'
    );
}

function renderCommunity() {
    renderSimpleList(
        elements.eventList,
        state.events,
        (event) => `<strong>${escapeHtml(event.title)}</strong> <span class="pill">${escapeHtml(event.event_type)}</span><br><span class="muted">${escapeHtml(formatDateTime(event.start_at))}${event.location ? ' | ' + escapeHtml(event.location) : ''}</span>${event.details ? `<br><span class="muted">${escapeHtml(event.details)}</span>` : ''}`,
        'No events added yet.'
    );

    renderSimpleList(
        elements.discussionList,
        state.posts,
        (post) => `<strong>${escapeHtml(post.title)}</strong><br><span class="muted">by ${escapeHtml(post.author_name)} on ${escapeHtml(formatDateTime(post.created_at))}</span><br>${escapeHtml(post.body)}`,
        'No discussion posts yet.'
    );

    renderSimpleList(
        elements.galleryList,
        state.gallery,
        (item) => `<strong>${escapeHtml(item.title)}</strong> <span class="pill">${escapeHtml(item.media_type)}</span><br><a class="inline-link" href="${encodeURI(item.media_url)}" target="_blank" rel="noreferrer">Open media</a>`,
        'No highlights added yet.'
    );

    renderSimpleList(
        elements.attendanceList,
        state.attendance,
        (entry) => `<strong>${escapeHtml(entry.player_name)}</strong> <span class="pill">${escapeHtml(entry.attendance_status)}</span><br><span class="muted">${escapeHtml(entry.event_title)} | ${escapeHtml(formatDateTime(entry.start_at))}</span>`,
        'No attendance records yet.'
    );
}

function populateSelect(selectElement, items, mapFn, placeholder = 'Select option', optional = false) {
    selectElement.innerHTML = '';

    const placeholderOption = document.createElement('option');
    placeholderOption.value = '';
    placeholderOption.textContent = placeholder;
    placeholderOption.selected = true;
    placeholderOption.disabled = !optional;
    selectElement.appendChild(placeholderOption);

    items.forEach((item) => {
        const option = document.createElement('option');
        const mapped = mapFn(item);
        option.value = mapped.value;
        option.textContent = mapped.label;
        selectElement.appendChild(option);
    });
}

function populateAllSelects() {
    const tournamentMap = (tournament) => ({
        value: String(tournament.id),
        label: `${tournament.name} (${tournament.format})`,
    });
    const playerMap = (player) => ({
        value: String(player.id),
        label: `${player.full_name} (${player.skill_level})`,
    });

    populateSelect(elements.entryTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.generateTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.scheduleTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.resultTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.bracketViewTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');

    populateSelect(elements.entryPlayerSelect, state.players, playerMap, 'Choose player');
    populateSelect(elements.paymentPlayerSelect, state.players, playerMap, 'Choose player');
    populateSelect(elements.historyPlayerSelect, state.players, playerMap, 'Choose player');
    populateSelect(elements.borrowPlayerSelect, state.players, playerMap, 'No linked player', true);
    populateSelect(elements.attendancePlayerSelect, state.players, playerMap, 'Choose player');

    populateSelect(
        elements.adjustEquipmentSelect,
        state.equipment,
        (item) => ({ value: String(item.id), label: `${item.item_name} (${item.available_quantity} available)` }),
        'Choose equipment item'
    );

    populateSelect(
        elements.attendanceEventSelect,
        state.events,
        (event) => ({ value: String(event.id), label: `${event.title} (${formatDateTime(event.start_at)})` }),
        'Choose event'
    );

    elements.scheduleMatchSelect.innerHTML = '';
    elements.resultMatchSelect.innerHTML = '';
    elements.resultWinnerSelect.innerHTML = '';
}

function renderTournamentView(data) {
    const tournament = data.tournament;
    const summary = `${tournament.name} | ${tournament.format} | ${tournament.status}${tournament.venue ? ' | ' + tournament.venue : ''}`;
    elements.bracketSummary.textContent = summary;

    renderSimpleList(
        elements.tournamentLeaderboardList,
        data.leaderboard,
        (entry) => `<strong>${escapeHtml(entry.full_name)}</strong><br><span class="muted">${entry.wins || 0}W / ${entry.losses || 0}L | ${entry.points || 0} pts</span>`,
        'No leaderboard data yet.'
    );

    elements.bracketContainer.innerHTML = '';
    const roundEntries = Object.entries(data.rounds || {});

    if (!roundEntries.length) {
        elements.bracketContainer.innerHTML = '<p class="muted">No fixtures generated yet for this tournament.</p>';
        return;
    }

    roundEntries.forEach(([roundName, matches]) => {
        const round = document.createElement('div');
        round.className = 'round';

        const title = document.createElement('h3');
        title.textContent = roundName;
        round.appendChild(title);

        matches.forEach((match) => {
            const node = document.createElement('div');
            node.className = 'match';
            const winner = match.winner_name ? `<div class="winner">Winner: ${escapeHtml(match.winner_name)}</div>` : '';
            const schedule = match.scheduled_at ? `<div class="muted">${escapeHtml(formatDateTime(match.scheduled_at))}${match.court_name ? ' | ' + escapeHtml(match.court_name) : ''}</div>` : '<div class="muted">Not scheduled</div>';
            const rally = match.rally_length ? `<div class="muted">Avg rally: ${escapeHtml(match.rally_length)} shots</div>` : '';
            node.innerHTML = `<strong>Match ${match.match_number}</strong> <span class="muted">(${escapeHtml(match.status)})</span><br>${escapeHtml(match.player1_name || 'TBD')} vs ${escapeHtml(match.player2_name || 'TBD')}${schedule}${winner}${rally}`;
            round.appendChild(node);
        });

        elements.bracketContainer.appendChild(round);
    });
}

function updateWinnerOptions(matchId) {
    const selected = state.bracketMatches.find((match) => String(match.id) === String(matchId));
    elements.resultWinnerSelect.innerHTML = '';

    if (!selected) {
        return;
    }

    populateSelect(
        elements.resultWinnerSelect,
        [
            { value: selected.player1_id, label: selected.player1_name },
            { value: selected.player2_id, label: selected.player2_name },
        ],
        (entry) => ({ value: String(entry.value), label: entry.label }),
        'Choose winner'
    );
}

async function loadDashboard() {
    const data = await apiGet('api/dashboard.php');
    renderDashboard(data);
}

async function loadPlayers() {
    const data = await apiGet('api/players.php');
    state.players = data.players;
    renderPlayers();
}

async function loadTournaments() {
    const data = await apiGet('api/tournaments.php');
    state.tournaments = data.tournaments;
    renderTournaments();
}

async function loadEquipment() {
    const data = await apiGet('api/inventory.php');
    state.equipment = data.equipment;
    state.equipmentLogs = data.logs;
    renderEquipment();
}

async function loadCommunity() {
    const data = await apiGet('api/community.php');
    state.events = data.events;
    state.posts = data.posts;
    state.gallery = data.gallery;
    state.attendance = data.attendance;
    renderCommunity();
}

async function loadPlayerHistory(playerId) {
    const data = await apiGet(`api/players.php?action=history&player_id=${playerId}`);
    renderPlayerHistory(data.history);
}

async function loadTournamentWorkflowData(tournamentId) {
    const data = await apiGet(`api/tournaments.php?action=bracket&tournament_id=${tournamentId}`);
    const matches = Object.values(data.rounds || {}).flat();

    state.scheduleMatches = matches.filter((match) => match.player1_id && match.player2_id && match.status !== 'Completed');
    state.bracketMatches = matches.filter((match) => match.player1_id && match.player2_id && match.status !== 'Completed');

    populateSelect(
        elements.scheduleMatchSelect,
        state.scheduleMatches,
        (match) => ({
            value: String(match.id),
            label: `${match.bracket_stage} R${match.round_number} M${match.match_number}: ${match.player1_name} vs ${match.player2_name}`,
        }),
        'Choose match'
    );

    populateSelect(
        elements.resultMatchSelect,
        state.bracketMatches,
        (match) => ({
            value: String(match.id),
            label: `${match.bracket_stage} R${match.round_number} M${match.match_number}: ${match.player1_name} vs ${match.player2_name}`,
        }),
        'Choose match'
    );

    elements.resultWinnerSelect.innerHTML = '';
    return data;
}

async function loadTournamentView(tournamentId) {
    const data = await apiGet(`api/tournaments.php?action=bracket&tournament_id=${tournamentId}`);
    renderTournamentView(data);
}

async function refreshAll() {
    await Promise.all([loadDashboard(), loadPlayers(), loadTournaments(), loadEquipment(), loadCommunity()]);
    populateAllSelects();
}

function setupTabs() {
    const buttons = document.querySelectorAll('.tab-button');
    const panels = document.querySelectorAll('.tab-panel');

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            buttons.forEach((item) => item.classList.remove('active'));
            panels.forEach((item) => item.classList.remove('active'));

            button.classList.add('active');
            document.getElementById(button.dataset.tab).classList.add('active');
        });
    });
}

function setupForms() {
    elements.playerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.playerForm).entries());

        try {
            await apiPost('api/players.php', payload);
            elements.playerForm.reset();
            await refreshAll();
            showToast('Player registered.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.paymentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.paymentForm).entries());

        try {
            await apiPost('api/players.php', { action: 'record_payment', ...payload });
            elements.paymentForm.reset();
            await refreshAll();
            showToast('Membership payment recorded.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.playerHistoryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const playerId = elements.historyPlayerSelect.value;
        if (!playerId) {
            showToast('Choose a player first.', true);
            return;
        }

        try {
            await loadPlayerHistory(playerId);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.tournamentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.tournamentForm).entries());

        try {
            await apiPost('api/tournaments.php', { action: 'create', ...payload });
            elements.tournamentForm.reset();
            await refreshAll();
            showToast('Tournament created.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.entryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.entryForm).entries());

        try {
            await apiPost('api/tournaments.php', { action: 'register_player', ...payload });
            elements.entryForm.reset();
            await refreshAll();
            showToast('Player registered to tournament.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.bracketGenerateForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.bracketGenerateForm).entries());

        try {
            await apiPost('api/tournaments.php', { action: 'generate_bracket', ...payload });
            await refreshAll();
            showToast('Fixtures generated.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.scheduleTournamentSelect.addEventListener('change', async (event) => {
        if (!event.target.value) {
            return;
        }

        try {
            await loadTournamentWorkflowData(event.target.value);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.resultTournamentSelect.addEventListener('change', async (event) => {
        if (!event.target.value) {
            return;
        }

        try {
            await loadTournamentWorkflowData(event.target.value);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.resultMatchSelect.addEventListener('change', (event) => {
        updateWinnerOptions(event.target.value);
    });

    elements.scheduleForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.scheduleForm).entries());

        try {
            await apiPost('api/tournaments.php', { action: 'schedule_match', ...payload });
            await refreshAll();
            if (elements.scheduleTournamentSelect.value) {
                await loadTournamentWorkflowData(elements.scheduleTournamentSelect.value);
            }
            showToast('Match scheduled.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.resultForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.resultForm).entries());

        try {
            await apiPost('api/tournaments.php', { action: 'record_result', ...payload });
            await refreshAll();
            if (elements.resultTournamentSelect.value) {
                const data = await loadTournamentWorkflowData(elements.resultTournamentSelect.value);
                renderTournamentView(data);
            }
            showToast('Match result recorded.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.bracketViewForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const tournamentId = elements.bracketViewTournamentSelect.value;

        if (!tournamentId) {
            showToast('Choose a tournament first.', true);
            return;
        }

        try {
            await loadTournamentView(tournamentId);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.equipmentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.equipmentForm).entries());

        try {
            await apiPost('api/inventory.php', { action: 'create', ...payload });
            elements.equipmentForm.reset();
            await refreshAll();
            showToast('Equipment item created.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.equipmentAdjustForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.equipmentAdjustForm).entries());

        try {
            await apiPost('api/inventory.php', { action: 'adjust', ...payload });
            elements.equipmentAdjustForm.reset();
            await refreshAll();
            showToast('Inventory updated.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.eventForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.eventForm).entries());

        try {
            await apiPost('api/community.php', { action: 'create_event', ...payload });
            elements.eventForm.reset();
            await refreshAll();
            showToast('Club event created.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.attendanceForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.attendanceForm).entries());

        try {
            await apiPost('api/community.php', { action: 'record_attendance', ...payload });
            await refreshAll();
            showToast('Attendance saved.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.discussionForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.discussionForm).entries());

        try {
            await apiPost('api/community.php', { action: 'create_post', ...payload });
            elements.discussionForm.reset();
            await refreshAll();
            showToast('Discussion post published.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.galleryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(elements.galleryForm).entries());

        try {
            await apiPost('api/community.php', { action: 'add_gallery_item', ...payload });
            elements.galleryForm.reset();
            await refreshAll();
            showToast('Gallery item added.');
        } catch (error) {
            showToast(error.message, true);
        }
    });
}

(async function init() {
    setupTabs();
    setupForms();

    try {
        await refreshAll();
        renderPlayerHistory([]);
    } catch (error) {
        showToast(error.message, true);
    }
})();
