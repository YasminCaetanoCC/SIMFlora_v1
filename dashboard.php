<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// CREATE / UPDATE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['salvar_flora'])) {
    $id_registro = $_POST['id_registro'];
    $nome = trim($_POST['nome_especie']);
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];

    if (!empty($id_registro)) {
        $stmt = $pdo->prepare("UPDATE flora_registros SET nome_especie = ?, latitude = ?, longitude = ? WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$nome, $lat, $lng, $id_registro, $usuario_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO flora_registros (usuario_id, nome_especie, latitude, longitude) VALUES (?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $nome, $lat, $lng]);
    }
    
    header("Location: dashboard.php");
    exit;
}

// DELETE
if (isset($_GET['excluir'])) {
    $id_excluir = $_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM flora_registros WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$id_excluir, $usuario_id]);
    header("Location: dashboard.php");
    exit;
}

// EDIT PREPARATION
$registro_edit = null;
if (isset($_GET['editar'])) {
    $id_editar = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM flora_registros WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$id_editar, $usuario_id]);
    $registro_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// READ & METRICS
$stmt = $pdo->prepare("SELECT * FROM flora_registros WHERE usuario_id = ? ORDER BY data_registro DESC");
$stmt->execute([$usuario_id]);
$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_registros = count($registros);

$stmt_especies = $pdo->prepare("SELECT COUNT(DISTINCT nome_especie) as total_unicas FROM flora_registros WHERE usuario_id = ?");
$stmt_especies->execute([$usuario_id]);
$especies_unicas = $stmt_especies->fetch(PDO::FETCH_ASSOC)['total_unicas'];

$json_registros = json_encode($registros);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - SIMFLORA</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <style>
        .dashboard-container { padding: 40px; color: #fff; max-width: 1200px; margin: auto; font-family: 'Space Grotesk', sans-serif; }
        .metricas-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .metrica-card { background: rgba(14,18,22,0.94); padding: 20px; border-radius: 12px; border: 1px solid rgba(42,229,0,0.15); display: flex; flex-direction: column; gap: 8px;}
        .metrica-titulo { font-size: 11px; color: #94cda8; text-transform: uppercase; letter-spacing: 0.1em; }
        .metrica-valor { font-size: 32px; font-weight: 700; color: #2AE500; }
        .form-crud { background: #111418; padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(0,219,231,0.3);}
        .form-crud input, .form-crud select { background: #000; border: 1px solid #333; color: #c1ffc4; padding: 12px; border-radius: 6px;}
        .form-crud select:disabled { opacity: 0.5; cursor: not-allowed; }
        #mapa-heatmap { height: 450px; border-radius: 16px; margin-top: 20px; border: 1px solid rgba(42,229,0,0.3); box-shadow: 0 10px 30px rgba(0,0,0,0.5);}
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: rgba(255,255,255,0.02); border-radius: 8px; overflow: hidden;}
        th, td { padding: 14px; border-bottom: 1px solid rgba(255,255,255,0.05); text-align: left; }
        th { background: rgba(42,229,0,0.1); color: #2AE500; font-weight: 600; text-transform: uppercase; font-size: 12px; letter-spacing: 0.05em;}
        td { font-size: 14px; color: #a0aab2; }
        .btn-acao { text-decoration: none; font-weight: 600; font-size: 12px; padding: 6px 12px; border-radius: 4px; margin-right: 5px; }
        .btn-editar { background: rgba(0,219,231,0.1); color: #00DBE7; border: 1px solid rgba(0,219,231,0.3); }
        .btn-excluir { background: rgba(255,77,77,0.1); color: #ff4d4d; border: 1px solid rgba(255,77,77,0.3); }
    </style>
</head>
<body>
    <div class="dashboard-container">
        
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px;">
            <div>
                <h1 style="color: #fff; margin-bottom: 5px;">Estação de Monitoramento SIMFLORA</h1>
                <p style="color: #a0aab2; margin: 0;">Analista Conectado: <strong style="color: #2AE500;"><?= htmlspecialchars($_SESSION['usuario_nome']) ?></strong></p>
            </div>
            <a href="logout.php" style="color: #00DBE7; text-decoration: none; font-weight: bold;">[ Encerrar Sessão ]</a>
        </div>

        <div class="biodiversity-ticker" style="margin-bottom: 25px;">
            <div class="ticker-label">🌍 RADAR GLOBAL GBIF - ÚLTIMAS ESPÉCIES DETECTADAS NO BRASIL</div>
            <div class="species-marquee" id="species-marquee">Estabelecendo conexão com a rede GBIF...</div>
        </div>

        <div class="metricas-grid">
            <div class="metrica-card">
                <span class="metrica-titulo">Total de Registros Espaciais</span>
                <span class="metrica-valor"><?= $total_registros ?></span>
            </div>
            <div class="metrica-card">
                <span class="metrica-titulo">Biodiversidade (Espécies Únicas)</span>
                <span class="metrica-valor" style="color: #00DBE7;"><?= $especies_unicas ?></span>
            </div>
        </div>

        <div class="form-crud">
            <h3 style="margin-bottom: 15px; color: #fff;">
                <?= $registro_edit ? 'Modo de Edição: Atualizando Registro #' . $registro_edit['id'] : 'Registrar Nova Ocorrência Georreferenciada' ?>
            </h3>
            
            <form method="POST" action="dashboard.php" style="display: flex; flex-direction: column; gap: 15px;">
                <input type="hidden" name="id_registro" value="<?= $registro_edit ? $registro_edit['id'] : '' ?>">
                
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <select id="estado-select" style="flex: 1; min-width: 150px;">
                        <option value="">1. Selecione o Estado (UF)</option>
                    </select>
                    <select id="cidade-select" disabled style="flex: 2; min-width: 200px;">
                        <option value="">2. Aguardando Estado...</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <input type="text" name="nome_especie" placeholder="Nome Científico da Espécie" required style="flex: 2; min-width: 200px;" 
                           value="<?= $registro_edit ? htmlspecialchars($registro_edit['nome_especie']) : '' ?>">
                           
                    <input type="number" step="0.00000001" name="latitude" id="lat-input" placeholder="Latitude" required style="flex: 1; min-width: 120px;"
                           value="<?= $registro_edit ? $registro_edit['latitude'] : '' ?>">
                           
                    <input type="number" step="0.00000001" name="longitude" id="lng-input" placeholder="Longitude" required style="flex: 1; min-width: 120px;"
                           value="<?= $registro_edit ? $registro_edit['longitude'] : '' ?>">
                           
                    <button type="submit" name="salvar_flora" class="btn-neon" style="border: none; cursor: pointer; flex: 1; min-width: 150px; background: <?= $registro_edit ? 'linear-gradient(135deg, #00DBE7 0%, #2AE500 100%)' : '' ?>;">
                        <?= $registro_edit ? 'Salvar Alterações' : 'Salvar no Banco' ?>
                    </button>
                </div>
                
                <?php if($registro_edit): ?>
                    <div style="text-align: right;">
                        <a href="dashboard.php" style="color: #ff4d4d; text-decoration: none; font-size: 13px; font-weight: bold;">Cancelar Edição</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div id="mapa-heatmap"></div>

        <h3 style="margin-top: 40px; color: #fff;">Seus Registros de Flora</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Espécie</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Data do Registro</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($registros as $reg): ?>
            <tr>
                <td>#<?= $reg['id'] ?></td>
                <td style="color: #fff; font-weight: 500;"><?= htmlspecialchars($reg['nome_especie']) ?></td>
                <td style="font-family: monospace;"><?= $reg['latitude'] ?></td>
                <td style="font-family: monospace;"><?= $reg['longitude'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($reg['data_registro'])) ?></td>
                <td>
                    <a href="dashboard.php?editar=<?= $reg['id'] ?>" class="btn-acao btn-editar">Editar</a>
                    <a href="dashboard.php?excluir=<?= $reg['id'] ?>" onclick="return confirm('Deseja excluir definitivamente este registro?')" class="btn-acao btn-excluir">Excluir</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://leaflet.github.io/Leaflet.heat/dist/leaflet-heat.js"></script>
    
    <script>
        // CONFIGURAÇÃO DO MAPA E CALOR
        var map = L.map('mapa-heatmap').setView([-22.7533, -41.8900], 10); 
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { maxZoom: 18 }).addTo(map);

        var pontos = <?= $json_registros ?>;
        var dadosCalor = pontos.map(p => [parseFloat(p.latitude), parseFloat(p.longitude), 1]);

        L.heatLayer(dadosCalor, { radius: 35, blur: 25, maxZoom: 12, gradient: { 0.3: '#00DBE7', 0.6: '#2AE500', 1.0: '#ffea00' } }).addTo(map);

        pontos.forEach(function(ponto) {
            L.circleMarker([ponto.latitude, ponto.longitude], { radius: 4, fillColor: '#fff', color: '#2AE500', weight: 1, opacity: 0.8, fillOpacity: 0.9 }).addTo(map)
            .bindPopup(`
                <div style="font-family: 'Space Grotesk', sans-serif; text-align: center;">
                    <strong style="color: #2AE500; font-size: 14px;">${ponto.nome_especie}</strong><br>
                    <span style="color: #555; font-size: 11px;">Lat: ${ponto.latitude}</span><br>
                    <span style="color: #555; font-size: 11px;">Lng: ${ponto.longitude}</span>
                </div>
            `);
        });

        // API DO GBIF
        fetch('https://api.gbif.org/v1/occurrence/search?country=BR&kingdomKey=6&limit=20')
            .then(res => res.json())
            .then(data => {
                const especies = data.results
                    .map(item => item.scientificName)
                    .filter(name => name)
                    .filter((v, i, a) => a.indexOf(v) === i); 
                    
                document.getElementById('species-marquee').innerText = especies.join(' • ') + ' • [ Sincronização GBIF Ativa ]';
            })
            .catch(() => document.getElementById('species-marquee').innerText = 'Falha ao conectar com satélite GBIF.');

        // API DO IBGE E OPENSTREETMAP
        const selectEstado = document.getElementById('estado-select');
        const selectCidade = document.getElementById('cidade-select');
        const inputLat = document.getElementById('lat-input');
        const inputLng = document.getElementById('lng-input');

        fetch('https://servicodados.ibge.gov.br/api/v1/localidades/estados?orderBy=nome')
            .then(res => res.json())
            .then(estados => {
                estados.forEach(estado => {
                    selectEstado.innerHTML += `<option value="${estado.sigla}">${estado.nome}</option>`;
                });
            });

        selectEstado.addEventListener('change', function() {
            const uf = this.value;
            selectCidade.innerHTML = '<option value="">Carregando Cidades...</option>';
            selectCidade.disabled = true;
            
            if(uf) {
                fetch(`https://servicodados.ibge.gov.br/api/v1/localidades/estados/${uf}/municipios?orderBy=nome`)
                    .then(res => res.json())
                    .then(cidades => {
                        selectCidade.innerHTML = '<option value="">2. Selecione a Cidade</option>';
                        cidades.forEach(cidade => {
                            selectCidade.innerHTML += `<option value="${cidade.nome}">${cidade.nome}</option>`;
                        });
                        selectCidade.disabled = false;
                    });
            }
        });

        selectCidade.addEventListener('change', function() {
            const cidade = this.value;
            const estado = selectEstado.value;
            
            if(cidade && estado) {
                inputLat.value = "Buscando...";
                inputLng.value = "Buscando...";
                
                const query = `${cidade}, ${estado}, Brasil`;
                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`)
                    .then(res => res.json())
                    .then(data => {
                        if(data.length > 0) {
                            inputLat.value = data[0].lat;
                            inputLng.value = data[0].lon;
                            map.flyTo([data[0].lat, data[0].lon], 13, { duration: 2 });
                        } else {
                            inputLat.value = "";
                            inputLng.value = "";
                            alert('Coordenadas exatas não encontradas para este município. Preencha manualmente.');
                        }
                    });
            }
        });
    </script>
</body>
</html>