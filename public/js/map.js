function renderMap(mapData, startRoomId = 0, currentRoomId = null) {
    console.log('=== RENDER MAP DEBUG ===');
    console.log('mapData:', mapData);
    console.log('startRoomId:', startRoomId);
    console.log('currentRoomId:', currentRoomId);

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

    const roomIds = Object.keys(mapData).map(id => parseInt(id));
    console.log('Available room IDs:', roomIds);

    if (!roomIds.includes(parseInt(startRoomId))) {
        startRoomId = roomIds.find(id => mapData[id] && mapData[id].visited) || roomIds[0];
        console.log('updated startRoomId to:', startRoomId);
    }

    const directions = {
        north: [0, -1],
        south: [0, 1],
        west: [-1, 0],
        east: [1, 0],
    };

    // Store room positions: roomId -> {x, y}
    let roomPositions = {};
    const visited = new Set();
    const queue = [[parseInt(startRoomId), 0, 0]];
    roomPositions[parseInt(startRoomId)] = {x: 0, y: 0};
    visited.add(parseInt(startRoomId));

    console.log('Starting BFS from room:', startRoomId);

    while (queue.length > 0) {
        const [roomId, x, y] = queue.shift();
        const room = mapData[roomId];

        console.log(`Processing room ${roomId} at (${x}, ${y}):`, room);

        if (!room || !room.exits) {
            console.log(`Room ${roomId} has no exits, skipping`);
            continue;
        }

        for (const [dir, neighborIdStr] of Object.entries(room.exits)) {
            const neighborId = parseInt(neighborIdStr);

            if (mapData[neighborId]) {
                const [dx, dy] = directions[dir] || [0, 0];
                const newX = x + dx;
                const newY = y + dy;
                
                // Check if this neighbor already has a position
                if (roomPositions[neighborId]) {
                    // Room already positioned, check if this is a better path
                    const existingPos = roomPositions[neighborId];
                    const distanceFromStart = Math.abs(newX) + Math.abs(newY);
                    const existingDistance = Math.abs(existingPos.x) + Math.abs(existingPos.y);
                    
                    // Keep the position that's closer to the start
                    if (distanceFromStart < existingDistance) {
                        roomPositions[neighborId] = { x: newX, y: newY };
                        console.log(`Repositioned room ${neighborId} to (${newX}, ${newY}) via ${dir}`);
                    }
                } else {
                    // New room, assign position
                    roomPositions[neighborId] = { x: newX, y: newY };
                    console.log(`Added room ${neighborId} at (${newX}, ${newY}) via ${dir}`);
                }
                
                if (!visited.has(neighborId)) {
                    visited.add(neighborId);
                    queue.push([neighborId, newX, newY]);
                }
            }
        }
    }

    roomPositions = resolveDuplicatePositions(roomPositions);

    console.log('Final room positions before cleanup:', roomPositions);

    // Normalize positions to avoid negative grid indexes
    const positions = Object.values(roomPositions);
    if (positions.length === 0) {
        console.error('No positions found');
        return;
    }

    const minX = Math.min(...positions.map(p => p.x));
    const minY = Math.min(...positions.map(p => p.y));

    console.log('Min X:', minX, 'Min Y:', minY);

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

    console.log('Final grid:', grid);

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
    console.log('=== END RENDER MAP DEBUG ===');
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

function resolveDuplicatePositions(roomPositions) {
    let hasDuplicates = true;
    while (hasDuplicates) {
        hasDuplicates = false;
        const positionCount = {};
        for (const [roomId, pos] of Object.entries(roomPositions)) {
            const posKey = `${pos.x},${pos.y}`;
            if (!positionCount[posKey]) {
                positionCount[posKey] = [];
            }
            positionCount[posKey].push(roomId);
        }

        for (const [posKey, roomIds] of Object.entries(positionCount)) {
            if (roomIds.length > 1) {
                hasDuplicates = true;
                // Move all but the first room down by 1 in y
                for (let i = 1; i < roomIds.length; i++) {
                    const roomId = roomIds[i];
                    const originalPos = roomPositions[roomId];
                    roomPositions[roomId] = { x: originalPos.x, y: originalPos.y + 1 };
                }
            }
        }
    }
    return roomPositions;
}