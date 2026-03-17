const state = {
    players: [],
    tournaments: [],
    equipment: [],
    bracketMatches: [],
};

const elements = {
    statsGrid: document.getElementById('statsGrid'),
    lowStockList: document.getElementById('lowStockList'),
    equipmentActivityList: document.getElementById('equipmentActivityList'),
    playerList: document.getElementById('playerList'),
    tournamentList: document.getElementById('tournamentList'),
    equipmentList: document.getElementById('equipmentList'),
    bracketContainer: document.getElementById('bracketContainer'),
    toast: document.getElementById('toast'),

    entryTournamentSelect: document.getElementById('entryTournamentSelect'),
    entryPlayerSelect: document.getElementById('entryPlayerSelect'),
    generateTournamentSelect: document.getElementById('generateTournamentSelect'),
    resultTournamentSelect: document.getElementById('resultTournamentSelect'),
    bracketViewTournamentSelect: document.getElementById('bracketViewTournamentSelect'),
    adjustEquipmentSelect: document.getElementById('adjustEquipmentSelect'),
    resultMatchSelect: document.getElementById('resultMatchSelect'),
    resultWinnerSelect: document.getElementById('resultWinnerSelect'),

    playerForm: document.getElementById('playerForm'),
    tournamentForm: document.getElementById('tournamentForm'),
    entryForm: document.getElementById('entryForm'),
    bracketGenerateForm: document.getElementById('bracketGenerateForm'),
    resultForm: document.getElementById('resultForm'),
    bracketViewForm: document.getElementById('bracketViewForm'),
    equipmentForm: document.getElementById('equipmentForm'),
    equipmentAdjustForm: document.getElementById('equipmentAdjustForm'),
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

function showToast(message, isError = false) {
    elements.toast.textContent = message;
    elements.toast.classList.add('show');
    elements.toast.classList.toggle('error', isError);

    setTimeout(() => {
        elements.toast.classList.remove('show');
        elements.toast.classList.remove('error');
    }, 2400);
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
        ['Players', summary.player_count],
        ['Tournaments', summary.tournament_count],
        ['Active Events', summary.active_tournaments],
        ['Gear Units', summary.equipment_total],
        ['Gear Available', summary.equipment_available],
    ];

    cards.forEach(([label, value]) => {
        const card = document.createElement('article');
        card.className = 'stat';
        card.innerHTML = `<div class="stat-label">${label}</div><div class="stat-value">${value}</div>`;
        elements.statsGrid.appendChild(card);
    });
}

function renderLowStock(items) {
    elements.lowStockList.innerHTML = '';
    if (!items.length) {
        elements.lowStockList.appendChild(createListItem('<span class="muted">No low stock alerts.</span>'));
        return;
    }

    items.forEach((item) => {
        elements.lowStockList.appendChild(
            createListItem(
                `<strong>${item.item_name}</strong><br><span class="muted">${item.available_quantity}/${item.total_quantity} available</span>`
            )
        );
    });
}

function renderEquipmentActivity(logs) {
    elements.equipmentActivityList.innerHTML = '';

    if (!logs.length) {
        elements.equipmentActivityList.appendChild(createListItem('<span class="muted">No activity yet.</span>'));
        return;
    }

    logs.forEach((log) => {
        const sign = log.quantity_change > 0 ? '+' : '';
        elements.equipmentActivityList.appendChild(
            createListItem(
                `<strong>${log.item_name}</strong> <span class="muted">(${log.action_type})</span><br>${sign}${log.quantity_change} units` +
                    (log.note ? `<br><span class="muted">${log.note}</span>` : '')
            )
        );
    });
}

function renderPlayers() {
    elements.playerList.innerHTML = '';

    if (!state.players.length) {
        elements.playerList.appendChild(createListItem('<span class="muted">No players registered yet.</span>'));
        return;
    }

    state.players.forEach((player) => {
        elements.playerList.appendChild(
            createListItem(
                `<strong>${player.full_name}</strong> (${player.skill_level})<br><span class="muted">${player.email}${
                    player.phone ? ' | ' + player.phone : ''
                }</span>`
            )
        );
    });
}

function renderTournaments() {
    elements.tournamentList.innerHTML = '';

    if (!state.tournaments.length) {
        elements.tournamentList.appendChild(createListItem('<span class="muted">No tournaments created yet.</span>'));
        return;
    }

    state.tournaments.forEach((tournament) => {
        elements.tournamentList.appendChild(
            createListItem(
                `<strong>${tournament.name}</strong> - ${tournament.event_date}<br><span class="muted">${tournament.status} | ${tournament.participant_count} players | ${tournament.match_count} matches</span>`
            )
        );
    });
}

function renderEquipment() {
    elements.equipmentList.innerHTML = '';

    if (!state.equipment.length) {
        elements.equipmentList.appendChild(createListItem('<span class="muted">No equipment items added yet.</span>'));
        return;
    }

    state.equipment.forEach((item) => {
        elements.equipmentList.appendChild(
            createListItem(
                `<strong>${item.item_name}</strong> (${item.category})<br><span class="muted">${item.available_quantity}/${item.total_quantity} available | ${item.condition_status} | ${
                    item.storage_location || 'No location'
                }</span>`
            )
        );
    });
}

function populateSelect(selectElement, items, mapFn, placeholder = 'Select option') {
    selectElement.innerHTML = '';

    const placeholderOption = document.createElement('option');
    placeholderOption.value = '';
    placeholderOption.textContent = placeholder;
    placeholderOption.disabled = true;
    placeholderOption.selected = true;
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
        label: `${tournament.name} (${tournament.event_date})`,
    });

    populateSelect(elements.entryTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.generateTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.resultTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');
    populateSelect(elements.bracketViewTournamentSelect, state.tournaments, tournamentMap, 'Choose tournament');

    populateSelect(
        elements.entryPlayerSelect,
        state.players,
        (player) => ({ value: String(player.id), label: `${player.full_name} (${player.skill_level})` }),
        'Choose player'
    );

    populateSelect(
        elements.adjustEquipmentSelect,
        state.equipment,
        (item) => ({ value: String(item.id), label: `${item.item_name} (${item.available_quantity} available)` }),
        'Choose equipment item'
    );

    elements.resultMatchSelect.innerHTML = '';
    elements.resultWinnerSelect.innerHTML = '';
}

async function loadDashboard() {
    const data = await apiGet('api/dashboard.php');
    renderStats(data.summary);
    renderLowStock(data.low_stock);
    renderEquipmentActivity(data.recent_equipment_activity);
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
    renderEquipment();
}

async function loadBracketView(tournamentId) {
    const data = await apiGet(`api/tournaments.php?action=bracket&tournament_id=${tournamentId}`);
    renderBracket(data.rounds);
    return data;
}

function renderBracket(rounds) {
    elements.bracketContainer.innerHTML = '';
    const roundEntries = Object.entries(rounds || {});

    if (!roundEntries.length) {
        elements.bracketContainer.innerHTML = '<p class="muted">No bracket generated yet for this tournament.</p>';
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

            const winner = match.winner_name ? `<div class="winner">Winner: ${match.winner_name}</div>` : '';
            node.innerHTML = `
                <strong>Match ${match.match_number}</strong> <span class="muted">(${match.status})</span><br>
                ${match.player1_name || 'TBD'} vs ${match.player2_name || 'TBD'}
                ${winner}
            `;

            round.appendChild(node);
        });

        elements.bracketContainer.appendChild(round);
    });
}

async function loadResultMatches(tournamentId) {
    const data = await apiGet(`api/tournaments.php?action=bracket&tournament_id=${tournamentId}`);
    const rounds = Object.values(data.rounds || {}).flat();

    state.bracketMatches = rounds.filter((match) => match.player1_id && match.player2_id && match.status !== 'Completed');

    populateSelect(
        elements.resultMatchSelect,
        state.bracketMatches,
        (match) => ({
            value: String(match.id),
            label: `Round ${match.round_number} Match ${match.match_number}: ${match.player1_name} vs ${match.player2_name}`,
        }),
        'Choose match'
    );

    elements.resultWinnerSelect.innerHTML = '';
}

function updateWinnerOptions(matchId) {
    const selected = state.bracketMatches.find((match) => String(match.id) === String(matchId));
    elements.resultWinnerSelect.innerHTML = '';

    if (!selected) {
        return;
    }

    const options = [
        { value: selected.player1_id, label: selected.player1_name },
        { value: selected.player2_id, label: selected.player2_name },
    ];

    populateSelect(
        elements.resultWinnerSelect,
        options,
        (entry) => ({ value: String(entry.value), label: entry.label }),
        'Choose winner'
    );
}

async function refreshAll() {
    await Promise.all([loadDashboard(), loadPlayers(), loadTournaments(), loadEquipment()]);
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
        const formData = new FormData(elements.playerForm);

        try {
            await apiPost('api/players.php', Object.fromEntries(formData.entries()));
            elements.playerForm.reset();
            await refreshAll();
            showToast('Player added successfully.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.tournamentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.tournamentForm);

        try {
            await apiPost('api/tournaments.php', {
                action: 'create',
                ...Object.fromEntries(formData.entries()),
            });
            elements.tournamentForm.reset();
            await refreshAll();
            showToast('Tournament created.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.entryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.entryForm);

        try {
            await apiPost('api/tournaments.php', {
                action: 'register_player',
                ...Object.fromEntries(formData.entries()),
            });
            elements.entryForm.reset();
            await refreshAll();
            showToast('Player registered to tournament.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.bracketGenerateForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.bracketGenerateForm);

        try {
            await apiPost('api/tournaments.php', {
                action: 'generate_bracket',
                ...Object.fromEntries(formData.entries()),
            });
            await refreshAll();
            showToast('Bracket generated.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.resultTournamentSelect.addEventListener('change', async (event) => {
        const tournamentId = event.target.value;
        if (!tournamentId) {
            return;
        }

        try {
            await loadResultMatches(tournamentId);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.resultMatchSelect.addEventListener('change', (event) => {
        updateWinnerOptions(event.target.value);
    });

    elements.resultForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.resultForm);

        try {
            await apiPost('api/tournaments.php', {
                action: 'record_result',
                ...Object.fromEntries(formData.entries()),
            });
            await refreshAll();

            if (elements.resultTournamentSelect.value) {
                await loadResultMatches(elements.resultTournamentSelect.value);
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
            await loadBracketView(tournamentId);
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.equipmentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.equipmentForm);

        try {
            await apiPost('api/inventory.php', {
                action: 'create',
                ...Object.fromEntries(formData.entries()),
            });
            elements.equipmentForm.reset();
            await refreshAll();
            showToast('Equipment item created.');
        } catch (error) {
            showToast(error.message, true);
        }
    });

    elements.equipmentAdjustForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.equipmentAdjustForm);

        try {
            await apiPost('api/inventory.php', {
                action: 'adjust',
                ...Object.fromEntries(formData.entries()),
            });
            elements.equipmentAdjustForm.reset();
            await refreshAll();
            showToast('Inventory updated.');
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
    } catch (error) {
        showToast(error.message, true);
    }
})();
