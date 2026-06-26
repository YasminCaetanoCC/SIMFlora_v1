// ============================================
// SIMFLORA - Dashboard de Monitoramento Vivo
// Integração: Leaflet, GBIF, ViaCEP + Nominatim
// ============================================

let currentMap = null;
let currentMarker = null;
let currentCoords = [-22.885, -42.028]; 

const GBIF_API = 'https://api.gbif.org/v1/occurrence/search';
const NOMINATIM_API = 'https://nominatim.openstreetmap.org/search';

function initMap() {
    currentMap = L.map('map').setView(currentCoords, 9);

    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; CartoDB',
        subdomains: 'abcd',
        maxZoom: 20,
        className: 'dark-map'
    }).addTo(currentMap);

    currentMap.dragging.disable();
    currentMap.touchZoom.disable();
    currentMap.doubleClickZoom.disable();
    currentMap.scrollWheelZoom.disable();

    updateMarker();

    return currentMap;
}

function updateMarker() {
    if (currentMarker) {
        currentMap.removeLayer(currentMarker);
    }

    currentMarker = L.circleMarker(currentCoords, {
        radius: 8,
        fillColor: '#2AE500',
        color: '#00DBE7',
        weight: 2,
        opacity: 0.9,
        fillOpacity: 0.8
    }).addTo(currentMap)
    .bindPopup(`Monitoramento SIMFLORA<br>Lat: ${currentCoords[0].toFixed(4)}<br>Lon: ${currentCoords[1].toFixed(4)}`, {
        className: 'popup-custom'
    });

    currentMap.setView(currentCoords, 9);
}

async function searchByCEP(cep) {
    const cleanCep = cep.replace(/\D/g, '');

    if (cleanCep.length !== 8) {
        alert('CEP deve ter 8 dígitos');
        return;
    }

    try {
        const viacepUrl = `https://viacep.com.br/ws/${cleanCep}/json/`;
        const viacepResponse = await fetch(viacepUrl);
        const viacepData = await viacepResponse.json();

        if (viacepData.erro) {
            alert('CEP não encontrado');
            return;
        }

        const localidade = viacepData.localidade || '';
        const uf = viacepData.uf || '';
        const bairro = viacepData.bairro || '';
        
        const searchQuery = `${localidade}, ${uf}, Brasil`;
        const nominatimUrl = `${NOMINATIM_API}?q=${encodeURIComponent(searchQuery)}&format=json&limit=1`;

        const nominatimResponse = await fetch(nominatimUrl, { 
            headers: { 'User-Agent': 'SIMFLORA-App' } 
        });
        const nominatimData = await nominatimResponse.json();

        if (!nominatimData || nominatimData.length === 0) {
            alert('Não foi possível geocodificar este CEP. Tente outra localidade.');
            return;
        }

        const lat = parseFloat(nominatimData[0].lat);
        const lon = parseFloat(nominatimData[0].lon);

        if (isNaN(lat) || isNaN(lon)) {
            alert('Coordenadas inválidas');
            return;
        }

        currentCoords = [lat, lon];
        updateMarker();

        const locationName = document.getElementById('location-name');
        if (locationName) {
            locationName.textContent = `${bairro}, ${localidade}`;
        }

        const cepInput = document.getElementById('cep-input');
        if (cepInput) cepInput.value = '';

        loadBiodiversityData();
    } catch (error) {
        alert('Erro ao buscar CEP. Verifique a conexão e tente novamente.\n\nDetalhes: ' + error.message);
    }
}

async function loadBiodiversityData() {
    try {
        const response = await fetch(
            `${GBIF_API}?decimalLatitude=${currentCoords[0]}&decimalLongitude=${currentCoords[1]}&km=50&kingdomKey=6&limit=20`
        );
        const data = await response.json();

        if (data.results && data.results.length > 0) {
            const species = data.results
                .map(r => r.scientificName || r.species || 'Espécie desconhecida')
                .filter(Boolean)
                .slice(0, 5);

            const marquee = document.getElementById('species-marquee');
            if (marquee) {
                marquee.textContent = species.join(' • ');
            }
        }
    } catch (error) {
        console.error('Erro ao carregar biodiversidade:', error);
    }
}

function initSearchControls() {
    const cepInput = document.getElementById('cep-input');
    const searchBtn = document.getElementById('search-cep');

    if (searchBtn && cepInput) {
        searchBtn.addEventListener('click', () => {
            searchByCEP(cepInput.value);
        });

        cepInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                searchByCEP(cepInput.value);
            }
        });
    }
}

function initAnimations() {
    const statusValues = document.querySelectorAll('.status-valor');
    statusValues.forEach(el => {
        el.style.animation = 'fadeIn 0.6s ease-in-out';
    });
}

const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .popup-custom {
        background: rgba(4,8,12,0.95) !important;
        border: 1px solid rgba(42,229,0,0.3) !important;
        border-radius: 12px !important;
        color: #c1ffc4 !important;
    }
    
    .dark-map {
        filter: brightness(0.8) contrast(1.1);
    }
`;
document.head.appendChild(style);

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('map')) {
        initMap();
        initSearchControls();
        initAnimations();
        loadBiodiversityData();
        
        setInterval(() => {
            loadBiodiversityData();
        }, 5 * 60 * 1000);
    }
});