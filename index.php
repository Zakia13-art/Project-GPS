<!DOCTYPE html>
<html>
<head>
    <title>GPS Live Map Pro</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />
    <style>
        body, html { margin:0; height:100%; font-family: 'Segoe UI', sans-serif; }
        
        /* Header */
        #header { height:60px; background:#007bff; color:white; display:flex; align-items:center; justify-content:space-between; padding:0 20px; }
        #controls input { padding:6px 12px; width:200px; border-radius:8px; border:1px solid #ccc; font-size:14px; margin-right:6px;}
        #controls button { padding:6px 10px; font-size:16px; border:none; border-radius:8px; cursor:pointer; transition:0.2s; margin-right:4px; }
        #controls #searchBtn { background:#0056b3; color:white; }
        #controls .modeBtn { background:#f0f0f0; }
        #controls .modeBtn:hover { background:#ddd; }

        /* Main layout */
        #main { display:flex; height: calc(100vh - 60px); }
        #sidebar { width:250px; background:#f8f9fa; padding:10px; overflow-y:auto; }
        #sidebar h3 { margin:10px 0 6px 0; font-size:16px; text-align:center; color:#333; }

        /* Menu pro */
        .menu-items { list-style:none; padding:0; margin-bottom:10px; }
        .menu-item {
            display:flex;
            align-items:center;
            padding:10px 12px;
            margin-bottom:8px;
            border-radius:8px;
            cursor:pointer;
            transition:0.3s;
            font-weight:600;
            color:#333;
            background:#f0f0f0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .menu-item:hover { background:#007bff; color:white; transform: translateX(4px); }
        .menu-icon { margin-right:8px; font-size:16px; }
        .menu-item.active { background:#0056b3; color:white; }

        /* Vehicles list */
        #vehicleList .vehicle-item { display:flex; justify-content: space-between; align-items:center; padding:6px 8px; margin-bottom:4px; border-radius:8px; cursor:pointer; transition: background 0.2s, transform 0.1s; background: #f8f9fa; }
        #vehicleList .vehicle-item:hover { background: #e2e6ea; transform: translateX(2px); }
        .vehicle-name { font-weight:600; color:#007bff; }
        .vehicle-time { font-size:12px; color:#555; }

        /* Map & pages */
        #map { flex:1; }
        #stats, #settings { flex:1; padding:20px; display:none; }

        /* Table stats */
        #stats table { width:100%; border-collapse:collapse; text-align:center; margin-top:10px;}
        #stats th, #stats td { padding:8px; border:1px solid #ccc; }

        /* Scrollbar */
        #sidebar::-webkit-scrollbar { width:6px; }
        #sidebar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius:3px; }
    </style>
</head>
<body>

<div id="header">
    <h1>GPS Live Map Pro</h1>
    <div id="controls">
        <input type="text" id="searchVehicle" placeholder="Search vehicle..."/>
        <button id="searchBtn">Search</button>
        <button id="darkModeBtn" class="modeBtn">🌙</button>
        <button id="lightModeBtn" class="modeBtn">🔅</button>
    </div>
</div>

<div id="main">
    <div id="sidebar">
        <h3>Menu</h3>
        <ul class="menu-items">
            <li class="menu-item" onclick="goPage('map')"><span class="menu-icon">🗺️</span> Carte</li>
            <li class="menu-item" onclick="goPage('stats')"><span class="menu-icon">📊</span> Statistiques</li>
            <li class="menu-item" onclick="goPage('settings')"><span class="menu-icon">⚙️</span> Paramètres</li>
        </ul>
        <h3>Véhicules</h3>
        <div id="vehicleList"></div>
    </div>

    <div id="map"></div>
    <div id="stats">
        <h2>Statistiques des véhicules</h2>
        <table id="statsTable">
            <thead>
                <tr>
                    <th>Véhicule</th>
                    <th>Nombre de points</th>
                    <th>Distance totale (km)</th>
                    <th>Dernière position</th>
                    <th>Dernière mise à jour</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div id="settings">Page Paramètres (à compléter)</div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>
<script>
let map = L.map('map').setView([33.5731, -7.5898], 6);

let lightLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
let darkLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { attribution: '&copy; OSM &copy; CARTO', subdomains: 'abcd', maxZoom: 19 });

let markers = {};
let markerCluster = L.markerClusterGroup();
map.addLayer(markerCluster);
let colors = ['blue','red','green','orange','purple','brown','cyan','magenta'];
let lastPosition = {};
let vehiclePaths = {};

// --- Add vehicle marker & polyline trace ---
function addVehicle(vehicle,index){
    let lat = parseFloat(vehicle.latitude);
    let lng = parseFloat(vehicle.longitude);
    if(isNaN(lat)||isNaN(lng)) return;

    let popupContent = `<b>${vehicle.name || vehicle.deviceID}</b><br>${vehicle.timeStampDate || vehicle.date}`;

    if(!markers[vehicle.deviceID]){
        let marker = L.marker([lat,lng]).bindPopup(popupContent);
        markers[vehicle.deviceID] = marker;
        markerCluster.addLayer(marker);
        addVehicleToSidebar(vehicle);

        vehiclePaths[vehicle.deviceID] = L.polyline([[lat,lng]], {
            color: colors[index % colors.length],
            weight: 3,
            opacity: 0.7
        }).addTo(map);
    } else {
        markers[vehicle.deviceID].setLatLng([lat,lng]).setPopupContent(popupContent);
        vehiclePaths[vehicle.deviceID].addLatLng([lat,lng]);
    }
}

// --- Sidebar ---
function addVehicleToSidebar(vehicle){
    const list = document.getElementById('vehicleList');
    const div = document.createElement('div');
    div.className = 'vehicle-item';
    div.innerHTML = `<span class="vehicle-name">${vehicle.name || vehicle.deviceID}</span>
                     <span class="vehicle-time">${vehicle.timeStampDate ? new Date(vehicle.timeStampDate).toLocaleTimeString() : ''}</span>`;
    div.onclick = ()=>{ 
        let m = markers[vehicle.deviceID];
        if(m){ map.setView(m.getLatLng(),15); m.openPopup(); }
    };
    list.appendChild(div);
}

// --- Load history ---
function loadHistory(){
    fetch("data.json")
    .then(res => res.json())
    .then(data => {
        if(typeof data !== 'object') return;
        let index = 0;
        for(const id in data){
            let arr = data[id];
            if(!Array.isArray(arr)) continue;
            arr.forEach(v => { if(v.latitude && v.longitude) addVehicle(v,index); });
            index++;
        }
    }).catch(err => console.error("History error:",err));
}

// --- Load live ---
function loadLive(){
    fetch("fetch.php")
    .then(res=>res.json())
    .then(data=>{
        if(!Array.isArray(data)) return;
        let index=0;
        data.forEach(v=>{ if(v.timeStampDate) addVehicle(v,index); });
    }).catch(err=>console.error(err));
}

// --- Search ---
function searchVehicle(){
    const term = document.getElementById('searchVehicle').value.toLowerCase();
    for(const id in markers){
        const marker = markers[id];
        const popupText = marker.getPopup().getContent().toLowerCase();
        if(popupText.includes(term)){
            marker.addTo(map);
            map.setView(marker.getLatLng(),15);
            marker.openPopup();
        } else {
            markerCluster.removeLayer(marker);
        }
    }
}
document.getElementById('searchVehicle').addEventListener('input',searchVehicle);
document.getElementById('searchBtn').addEventListener('click',searchVehicle);

// --- Dark/Light mode ---
document.getElementById('darkModeBtn').addEventListener('click',()=>{ map.removeLayer(lightLayer); map.addLayer(darkLayer); });
document.getElementById('lightModeBtn').addEventListener('click',()=>{ map.removeLayer(darkLayer); map.addLayer(lightLayer); });

// --- Page navigation & active menu ---
function setActiveMenu(page){
    document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
    if(page==='map') document.querySelector('.menu-item[onclick*="map"]').classList.add('active');
    if(page==='stats') document.querySelector('.menu-item[onclick*="stats"]').classList.add('active');
    if(page==='settings') document.querySelector('.menu-item[onclick*="settings"]').classList.add('active');
}
function goPage(page){
    document.getElementById('map').style.display = (page==='map') ? 'block' : 'none';
    document.getElementById('stats').style.display = (page==='stats') ? 'block' : 'none';
    document.getElementById('settings').style.display = (page==='settings') ? 'block' : 'none';
    setActiveMenu(page);
    if(page==='stats') loadStats();
}

// --- Haversine distance ---
function getDistance(lat1, lon1, lat2, lon2){
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLon/2)**2;
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

// --- Load Stats Table ---
function loadStats(){
    fetch("data.json")
    .then(res=>res.json())
    .then(data=>{
        const tbody = document.querySelector("#statsTable tbody");
        tbody.innerHTML = "";
        for(const id in data){
            const points = data[id];
            let totalDistance = 0;
            for(let i=1; i<points.length; i++){
                totalDistance += getDistance(
                    parseFloat(points[i-1].latitude), parseFloat(points[i-1].longitude),
                    parseFloat(points[i].latitude), parseFloat(points[i].longitude)
                );
            }
            const last = points[points.length-1];
            const row = `<tr>
                <td>${id}</td>
                <td>${points.length}</td>
                <td>${totalDistance.toFixed(2)}</td>
                <td>${last.latitude}, ${last.longitude}</td>
                <td>${new Date(last.timeStampDate).toLocaleString()}</td>
            </tr>`;
            tbody.innerHTML += row;
        }
    })
    .catch(err=>console.error("Stats error:",err));
}

// --- Initial load ---
loadHistory();
loadLive();
setInterval(loadLive,5000);
goPage('map'); // default page
</script>
</body>
</html>
