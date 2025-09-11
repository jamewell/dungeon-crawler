let currentGameState = {};

function updateGameState(state) {
    currentGameState = state;

    document.getElementById('status-message').textContent = state.message || '';

    const playerStats = document.getElementById('player-stats');
    if (state.player) {
        playerStats.innerHTML = `
            Health: ${state.player.health}/${state.player.maxHealth} |
            Attack: ${state.player.attack} |
            Defence: ${state.player.defence} |
            Score: ${state.player.score}
        `;
    }

    const roomContent = document.getElementById('room-content');
    roomContent.innerHTML = '';

    const roomDescription = document.getElementById('room-description');
    if (state.room && state.room.description) {
        roomDescription.textContent = state.room.description;
    }

    if (state.room) {
        if (state.room.hasMonster) {
            const monsterDiv = document.createElement('div');
            monsterDiv.className = 'monster-info';
            monsterDiv.innerHTML = `
                <strong>Monster:</strong> ${state.room.monster.name} 
                (HP: ${state.room.monster.health})
            `;
            roomContent.appendChild(monsterDiv);
        }

        if (state.room.hasItem) {
            const itemDiv = document.createElement('div');
            itemDiv.className = 'item-info';
            itemDiv.innerHTML = `
                <strong>Item:</strong> ${state.room.item.name}
            `;
            roomContent.appendChild(itemDiv);
        }

        if (state.room.isExit) {
            const exitDiv = document.createElement('div');
            exitDiv.className = 'exit-info';
            exitDiv.innerHTML = '<strong>EXIT!</strong>';
            roomContent.appendChild(exitDiv);
        }
    }

    const combatActions = document.createElement('combat-actions');
    if (combatActions) {
        combatActions.style.display = state.inCombat ? 'flex' : 'none';
    }

    const currentRoomId = state.currentRoomId;
    if (state.map) {
        console.log('Current room ID from backend:', currentRoomId);
        renderMap(state.map, 0, currentRoomId);
    }

    const buttons = document.querySelectorAll('button');
    buttons.forEach(button => {
        if ((state.status === 'dead' || state.status === 'won') && button.id !== 'restart-btn') {
            button.disabled = true;
        } else {
            button.disabled = false;
        }
    });
}

async function sendAction(action, data = {}) {
    try {
        const formData = new FormData();
        formData.append('action', action);

        for (const [key, value] of Object.entries(data)) {
            formData.append(key, value);
        }

        const response = await fetch('', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        updateGameState(result);
    } catch (error) {
        console.log('Error: ', error);
        alert('An error occurred while processing your action.');
    }
}

function move(direction) {
    sendAction('move', {direction});
}

function attack() {
    sendAction('attack');
}

function pickup() {
    sendAction('pickup');
}

function restart() {
    if (confirm('Are you sure you want to restart the game?')) {
        sendAction('restart');
    }
}