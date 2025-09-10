function renderMap(mapData, startRoomId = 0, currentRoomId = null) {
    console.log('mapData', mapData);
    const mapContainer = document.getElementById('dungeon-map');
    if (!mapContainer) {
        console.error('Map Countainer not found');
        return;
    }

    mapContainer.innerHTML = '';

    if (!mapData) {
        console.error('Invalid map data');
        return;
    }

    if (!mapData[startRoomId]) {
        startRoomId = Object.keys(mapData).find(id => mapData[id] && mapData[id].visited) || '0';
    }

    const directions = {
        north: [0, -1],
        south: [0, 1],
        west: [-1, 0],
        east: [1, 0],
    };

    // Store room positions: roomId -> {x, y}
    const roomPositions = {};
    const queue = [[startRoomId, 0, 0]];
    roomPositions[startRoomId] = {x: 0, y: 0};

    while (queue.length > 0) {
        const [roomId, x, y] = queue.shift();
        const room = mapData[roomId];
        if (!room || !room.exits) continue;

        for (const [dir, neighborId] of Object.entries(room.exits)) {
            if (!(neighborId in roomPositions)) {
                const [dx, dy] = directions[dir];
                const newX = x + dx;
                const newY = y + dy;
                roomPositions[neighborId] = { x: newX, y: newY };
                queue.push([neighborId, newX, newY]);
            }
        }
    }

    // Normalize positions to avoid negative grid indexes
    const positions = Object.values(roomPositions);
    const minX = Math.min(...positions.map(p => p.x));
    const minY = Math.min(...positions.map(p => p.y));

    for (const pos of positions) {
        pos.x -= minX;
        pos.y -= minY;
    }

    // Get grid dimensions
    const maxX = Math.max(...positions.map(p => p.x));
    const maxY = Math.max(...positions.map(p => p.y));

    // Create grid
    const grid = Array.from({ length: maxY + 1 }, () => 
        Array.from({ length: maxX + 1 }, () => null)
    );

    // populate grid with rooms
    for (const [roomId, { x, y }] of Object.entries(roomPositions)) {
        grid[y][x] = {
            ...mapData[roomId],
            id: roomId
        };
    }

    // render grid
    for (let y = 0; y < grid.length; y++) {
        const row = document.createElement('div');
        row.className = 'map-row';

        for (let x = 0; x < grid[y].length; x++) {
            const cell = document.createElement('div');
            cell.className = 'room-cell';

            const room = grid[y][x];

            if (room) {
                if (room.visited) {
                    if (room.id == currentRoomId) {
                        cell.classList.add('room-current');
                        cell.textContent = '@';
                        cell.title = 'Current position';
                    }
                    else if (room.isExit) {
                        cell.classList.add('room-exit');
                        cell.textContent = 'E';
                        cell.title = 'Exit';
                    }
                    else if (room.hasMonster) {
                        cell.classList.add('room-monster');
                        cell.textContent = 'M';
                        cell.title = 'Monster here';
                    }
                    else if (room.hasItem) {
                        cell.classList.add('room-item');
                        cell.textContent = 'I';
                        cell.title = 'Item here';
                    }
                    else {
                        cell.classList.add('room-visited');
                        cell.textContent = '.';
                        cell.title = 'Visited room';
                    }
                    
                } else {
                    const hasVisitedNeighbor = checkForVisitedNeighbor(room.id, mapData);
                    if (hasVisitedNeighbor) {
                        cell.classList.add('room-unknown');
                        cell.textContent = '?';
                        cell.title = 'Unknown room';
                    } else {
                        cell.classList.add('room-hidden');
                cell.textContent = '';
                    }  
                }
            } else {
                cell.classList.add('room-empty');
                cell.textContent = '';
            }

            row.appendChild(cell);
        }

        mapContainer.appendChild(row);
    }

}

function checkForVisitedNeighbor(roomId, mapData) {
    const room = mapData[roomId];

    if (!room || !room.exits) return false;

    for (const neighborId of Object.values(room.exits)) {
        const neighbor = mapData[neighborId];
        if (neighbor && neighbor.visited) {
            return true;
        }
    }

    return false;
}