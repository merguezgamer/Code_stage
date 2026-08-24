<?php
if (!defined('ABSPATH')) exit;

/* ==========================================================================
   1. ENREGISTREMENT DU SHORTCODE
   ========================================================================== */
add_shortcode('department_org_chart', 'intranet_department_org_chart_shortcode');

function intranet_department_org_chart_shortcode() {

    // Enqueue du fichier CSS externe avec versioning automatique basé sur la modification du fichier
    wp_enqueue_style(
        'intranet-org-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/org-chart.css',
        [],
        filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/org-chart.css')
    );

    global $wpdb;
    $table = $wpdb->prefix . 'intranet_organigramme';

    // Récupération des services distincts pour la liste latérale
    $groups_list = $wpdb->get_col("
        SELECT DISTINCT service
        FROM $table
        WHERE service IS NOT NULL AND service != ''
        ORDER BY service ASC
    ");

    // Palette de couleurs pour attribuer dynamiquement aux services
    $palette = [
        '#1a3c6e', '#0284c7', '#0891b2', '#0d9488', '#059669',
        '#65a30d', '#ca8a04', '#d97706', '#dc2626', '#9333ea'
    ];

    ob_start();
?>

<div class="org7-wrap">
    <!-- Zone de la scène graphique (Organigramme) -->
    <div class="org7-stage" id="org7Stage">
        <div class="org7-scene" id="org7Scene">
            <svg class="org7-svg" id="org7Svg"></svg>
            <div class="org7-core" id="org7Core">
                <div class="org7-core-main">Mairie de<br>Coulommiers</div>
            </div>
        </div>
    </div>

    <!-- Barre de recherche -->
    <div class="org7-controls">
        <div class="org7-search-wrap">
            <input type="search" id="org7Search" placeholder="Rechercher un agent...">
        </div>
    </div>

    <!-- Panneaux inférieurs (Listes) -->
    <div class="org7-bottom">
        <!-- Liste des Services -->
        <div class="org7-panel">
            <h3>📁 Services</h3>
            <div id="org7ServiceList">
                <?php foreach($groups_list as $i => $group):
                    $color = $palette[$i % count($palette)];
                ?>
                <div class="org7-srv-item" data-group="<?= esc_attr($group); ?>" data-color="<?= esc_attr($color); ?>">
                    <span class="org7-srv-dot" style="background:<?= esc_attr($color); ?>"></span>
                    <?= esc_html($group); ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Liste des Agents du service sélectionné -->
        <div class="org7-panel">
            <h3>👥 Agents</h3>
            <div id="org7AgentList">
                <div class="org7-empty">Sélectionnez un service.</div>
            </div>
        </div>
    </div>
</div>

<!-- Tooltip flottant au survol -->
<div class="org7-tooltip" id="org7Tooltip"></div>

<script>
(function(){
    const ajaxUrl = "<?= esc_js( admin_url('admin-ajax.php') ); ?>";
    const palette = <?= json_encode($palette); ?>;

    const stage     = document.getElementById('org7Stage');
    const scene     = document.getElementById('org7Scene');
    const svgEl     = document.getElementById('org7Svg');
    const core      = document.getElementById('org7Core');
    const agentList = document.getElementById('org7AgentList');
    const searchEl  = document.getElementById('org7Search');
    const tooltip   = document.getElementById('org7Tooltip');
    const srvItems  = document.querySelectorAll('.org7-srv-item');

    let currentView = 'root';
    let searchTimer = null;
    let activeServiceNode = null;

    /* ── Utilitaires ──────────────────────────────────── */

    function ini(str, max) {
        max = max || 2;
        if (!str) return '?';
        const w = str.replace(/[()[\]]/g,'').split(/[\s\-']+/).filter(function(x){ return x.length > 1; });
        if (!w.length) return str.substring(0,max).toUpperCase();
        if (w.length === 1) return w[0].substring(0,max).toUpperCase();
        return (w[0][0] + w[1][0]).toUpperCase();
    }

    function adaptStageHeight() {
        stage.style.setProperty('--stage-h', '700px');
        return 700;
    }

    function calcRadius(count) {
        return Math.min(130 + (count * 6), 200);
    }

    function drawLine(x1, y1, x2, y2, color, delay) {
        const l   = document.createElementNS('http://www.w3.org/2000/svg','line');
        const len = Math.hypot(x2-x1, y2-y1);
        l.setAttribute('x1',x1); l.setAttribute('y1',y1);
        l.setAttribute('x2',x2); l.setAttribute('y2',y2);
        l.setAttribute('stroke',color);
        l.setAttribute('class','org7-line');
        l.style.setProperty('--ll', len+'px');
        svgEl.appendChild(l);
        setTimeout(function(){ l.classList.add('drawn'); }, delay || 0);
    }

    function animateTrackingLine(x1Start, y1Start, x1End, y1End, x2Start, y2Start, x2End, y2End, color) {
        const tLine = document.createElementNS('http://www.w3.org/2000/svg','line');
        tLine.setAttribute('stroke', color);
        tLine.setAttribute('stroke-width', '2');
        tLine.setAttribute('class', 'org7-line drawn');
        svgEl.appendChild(tLine);

        const startTime = performance.now();
        const duration = 450;
        const easeOutCubic = t => 1 - Math.pow(1 - t, 3);

        function track(now) {
            const progress = Math.min(1, (now - startTime) / duration);
            const ease = easeOutCubic(progress);

            const cx1 = x1Start + (x1End - x1Start) * ease;
            const cy1 = y1Start + (y1End - y1Start) * ease;
            const cx2 = x2Start + (x2End - x2Start) * ease;
            const cy2 = y2Start + (y2End - y2Start) * ease;

            tLine.setAttribute('x1', cx1);
            tLine.setAttribute('y1', cy1);
            tLine.setAttribute('x2', cx2);
            tLine.setAttribute('y2', cy2);

            if (progress < 1) {
                requestAnimationFrame(track);
            } else {
                tLine.remove();
            }
        }
        requestAnimationFrame(track);
    }

    function setupTooltip(el, label) {
        el.addEventListener('mouseenter', function(e) {
            tooltip.textContent = label;
            tooltip.style.left  = e.clientX + 'px';
            tooltip.style.top   = e.clientY + 'px';
            tooltip.classList.add('visible');
        });
        el.addEventListener('mousemove', function(e) {
            tooltip.style.left = e.clientX + 'px';
            tooltip.style.top  = e.clientY + 'px';
        });
        el.addEventListener('mouseleave', function() {
            tooltip.classList.remove('visible');
        });
    }

    function makeNode(x, y, initials, color, type, label) {
        const el = document.createElement('div');
        el.className = 'org7-node org7-node--' + type;
        el.style.left = x + 'px';
        el.style.top  = y + 'px';
        if (type === 'service') el.style.background = color;
        if (type === 'agent')   el.style.borderColor = color;
        el.innerHTML = '<span class="org7-ini">' + initials + '</span>';
        el.dataset.label = label;
        scene.appendChild(el);

        setupTooltip(el, label);
        return el;
    }

    function popNode(el, delay) {
        setTimeout(function(){ el.classList.add('pop'); }, delay);
    }

    function clear() {
        svgEl.innerHTML = '';
        scene.querySelectorAll('.org7-node, .org7-parent-badge').forEach(function(n){ n.remove(); });
        tooltip.classList.remove('visible');
    }

    function resetCore(html, extraClass, bg) {
        core.className = 'org7-core' + (extraClass ? ' ' + extraClass : '');
        core.innerHTML = html;
        if (bg) core.style.background = bg;
        else core.style.background = '';
    }

    /* ── CINÉMATIQUE : DEPLIEMENT VIA CLIC NOEUD RACINE ── */
    function morphToServiceWithData(clickedEl, group, color, angle, data) {
        currentView = 'service';
        activeServiceNode = clickedEl; 
        
        const stageH = adaptStageHeight();
        const c      = { x: stage.offsetWidth / 2, y: stageH / 2 };
        
        const isLargeTeam = data.length > 15;
        const radius = isLargeTeam ? 215 : calcRadius(data.length);
        const edgeRadius = isLargeTeam ? 320 : radius + 95; 

        const parentX = Math.round(c.x - Math.cos(angle) * edgeRadius);
        const parentY = Math.round(c.y - Math.sin(angle) * edgeRadius);

        core.dataset.lastX = parentX;
        core.dataset.lastY = parentY;

        const nx = parseFloat(clickedEl.style.left);
        const ny = parseFloat(clickedEl.style.top);

        scene.querySelectorAll('.org7-node--service').forEach(node => {
            if (node !== clickedEl) {
                node.style.transition = 'transform 0.25s ease, opacity 0.2s ease';
                node.style.opacity = '0';
                node.style.transform = 'translate(-50%, -50%) scale(0)';
            }
        });
        svgEl.innerHTML = '';

        animateTrackingLine(c.x, c.y, parentX, parentY, nx, ny, c.x, c.y, '#cbd5e1');

        clickedEl.style.zIndex = '15';
        clickedEl.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
        clickedEl.style.transform = `translate(calc(-50% + ${c.x - nx}px), calc(-50% + ${c.y - ny}px)) scale(2.5)`;
        clickedEl.innerHTML = `<span class="org7-ini-scaled">${group}</span>`;

        core.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
        core.style.transform = `translate(calc(-50% + ${parentX - c.x}px), calc(-50% + ${parentY - c.y}px)) scale(0.96)`;
        core.innerHTML = '<div class="org7-core-main">🏛️ Mairie<br><span class="org7-back-badge">↩ Retour</span></div>';

        setTimeout(function() {
            svgEl.innerHTML = '';
            drawLine(c.x, c.y, parentX, parentY, '#cbd5e1', 0);
            renderAgentsOnly(data, color, radius, c);
            stage.style.pointerEvents = 'auto';
        }, 450);
    }

    /* ── CINÉMATIQUE : TRANSITION DEPUIS RECHERCHE OU BAS ── */
    function displayServiceView(group, agentIdToFocus) {
        currentView = 'service';
        clear();
        
        const item = Array.from(srvItems).find(i => i.dataset.group === group);
        if (!item) return;
        const color = item.dataset.color;
        const index = Array.from(srvItems).indexOf(item);
        const count = srvItems.length;
        const angle = (index * 2 * Math.PI / count) - Math.PI / 2;
        
        setActive(group);
        
        const stageH = adaptStageHeight();
        const c      = { x: stage.offsetWidth / 2, y: stageH / 2 };
        
        fetch(ajaxUrl + '?action=get_department_agents&group=' + encodeURIComponent(group))
            .then(r => r.json())
            .then(res => {
                const data = res.data || [];
                const isLargeTeam = data.length > 15;
                const radius = isLargeTeam ? 215 : calcRadius(data.length);
                const edgeRadius = isLargeTeam ? 320 : radius + 95; 
                
                const parentX = Math.round(c.x - Math.cos(angle) * edgeRadius);
                const parentY = Math.round(c.y - Math.sin(angle) * edgeRadius);
                
                core.dataset.lastX = parentX;
                core.dataset.lastY = parentY;
                
                core.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
                core.style.transform = `translate(calc(-50% + ${parentX - c.x}px), calc(-50% + ${parentY - c.y}px)) scale(0.96)`;
                core.innerHTML = '<div class="org7-core-main">🏛️ Mairie<br><span class="org7-back-badge">↩ Retour</span></div>';
                
                const sNode = document.createElement('div');
                sNode.className = 'org7-node org7-node--service';
                sNode.style.left = c.x + 'px';
                sNode.style.top  = c.y + 'px';
                sNode.style.background = color;
                sNode.style.zIndex = '15';
                sNode.style.transform = 'translate(-50%, -50%) scale(2.5)';
                sNode.innerHTML = `<span class="org7-ini-scaled">${group}</span>`;
                sNode.dataset.label = group;
                scene.appendChild(sNode);
                setupTooltip(sNode, group);
                
                sNode.classList.add('pop');
                activeServiceNode = sNode;
                
                drawLine(c.x, c.y, parentX, parentY, '#cbd5e1', 0);
                renderAgentsOnly(data, color, radius, c);
                
                if (agentIdToFocus) {
                    setTimeout(function() {
                        focusAgent(agentIdToFocus);
                    }, 200);
                }
            });
    }

    /* ── CINÉMATIQUE : VOYAGE RETOUR À L'ACCUEIL ── */
    function morphToRoot() {
        if (!activeServiceNode) { showRoot(); return; }
        stage.style.pointerEvents = 'none';

        const stageH = adaptStageHeight();
        const c      = { x: stage.offsetWidth / 2, y: stageH / 2 };

        const nx = parseFloat(activeServiceNode.style.left) || c.x;
        const ny = parseFloat(activeServiceNode.style.top) || c.y;
        const parentX = parseFloat(core.dataset.lastX);
        const parentY = parseFloat(core.dataset.lastY);

        scene.querySelectorAll('.org7-node--agent').forEach(node => {
            node.style.transition = 'transform 0.2s ease, opacity 0.2s ease';
            node.style.opacity = '0';
            node.style.transform = 'translate(-50%, -50%) scale(0)';
        });

        svgEl.innerHTML = '';
        animateTrackingLine(parentX, parentY, c.x, c.y, c.x, c.y, nx, ny, '#cbd5e1');

        core.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
        core.style.transform = 'translate(-50%, -50%) scale(1)';
        core.innerHTML = '<div class="org7-core-main">Mairie de<br>Coulommiers</div>';

        activeServiceNode.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
        activeServiceNode.style.transform = 'translate(-50%, -50%) scale(1)';
        const originalInitials = ini(activeServiceNode.dataset.label, 3);
        activeServiceNode.innerHTML = `<span class="org7-ini">${originalInitials}</span>`;

        setTimeout(function() {
            activeServiceNode.style.zIndex = '';
            activeServiceNode = null;
            showRoot();
            stage.style.pointerEvents = 'auto';
        }, 450);
    }

    /* ── RENDU ET RÉPARTITION DOUBLE ANNEAU DES AGENTS ── */
    function renderAgentsOnly(data, color, radius, c) {
        if (!data.length) {
            agentList.innerHTML = '<div class="org7-empty">Aucun agent dans ce service.</div>';
            return;
        }

        const total = data.length;
        const isLargeTeam = total > 15; 

        data.forEach(function(agent, i) {
            let currentRadius = radius;
            let angle;

            if (isLargeTeam) {
                const isOuter = i % 2 === 0;
                currentRadius = isOuter ? 215 : 145; 

                const countInCircle = isOuter ? Math.ceil(total / 2) : Math.floor(total / 2);
                const indexInCircle = Math.floor(i / 2);
                
                angle = (indexInCircle * 2 * Math.PI / countInCircle) - Math.PI / 2;
                
                if (isOuter) {
                    angle += Math.PI / countInCircle; // Quinconce
                }
            } else {
                angle = (i * 2 * Math.PI / total) - Math.PI / 2;
                currentRadius = radius;
            }

            const nx    = Math.round(c.x + Math.cos(angle) * currentRadius);
            const ny    = Math.round(c.y + Math.sin(angle) * currentRadius);
            const d     = 20 * i + 10;

            drawLine(c.x, c.y, nx, ny, color, d);

            const initials = ini(agent.name);
            const el = makeNode(nx, ny, initials, color, 'agent', agent.name);
            el.dataset.id = agent.id; 
            popNode(el, d + 30);

            // Clic sur la bulle
            el.addEventListener('click', function(){
                if (currentView === 'search') {
                    displayServiceView(agent.service, agent.id);
                } else {
                    focusAgent(agent.id);
                }
            });

            // Effet miroir Entrée/Sortie du survol vers le bas
            el.addEventListener('mouseenter', function() {
                const row = document.getElementById('org7-agent-' + agent.id);
                if (row) row.classList.add('hovered');
            });
            el.addEventListener('mouseleave', function() {
                const row = document.getElementById('org7-agent-' + agent.id);
                if (row) row.classList.remove('hovered');
            });
        });

        renderAgentList(data, color);
    }

    /* ── RENDU DE LA LISTE TEXTUELLE INFÉRIEURE ── */
function renderAgentList(data, color) {
    console.log("Données reçues du PHP :", data);
    agentList.innerHTML = '';
    data.forEach(function(agent) {
        const div = document.createElement('div');
        div.className = 'org7-agent-row';
        div.id = 'org7-agent-' + agent.id;
        const initials = ini(agent.name);
        
        // Préparation des éléments de contact
        let contactItems = [];
        
        if (agent.email) {
            contactItems.push('<span>✉ <a href="mailto:' + agent.email + '">' + agent.email + '</a></span>');
        }
        
        if (agent.phone) {
            contactItems.push('<span>📞 <a href="tel:' + agent.phone + '">' + agent.phone + '</a></span>');
        }

        const contactHTML = contactItems.join('<span style="color: #cbd5e1; margin: 0 4px;">|</span>');

        // 🏢 AJOUT LOGIQUE : Si on est en mode recherche, on prépare la ligne du service
        let serviceHTML = '';
        if (currentView === 'search' && agent.service) {
            serviceHTML = '<div class="org7-agent-service" style="font-size: 11px; color: #64748b; margin-top: 2px; font-weight: 500;">🏢 ' + agent.service + '</div>';
        }

        div.innerHTML =
            '<div class="org7-agent-left">' +
                '<div class="org7-avatar" style="background:' + color + '">' + initials + '</div>' +
                '<div>' +
                    '<div class="org7-agent-name">' + agent.name + '</div>' +
                    serviceHTML + // <-- INJECTION ICI (Apparaît sous le nom uniquement en recherche)
                '</div>' +
            '</div>' +
            '<div class="org7-agent-contacts" style="display: flex; gap: 12px; align-items: center; white-space: nowrap;">' + 
                contactHTML + 
            '</div>';
        
        // Clic sur la ligne pour focus le graphique
        div.addEventListener('click', function() {
            if (currentView === 'search') {
                displayServiceView(agent.service, agent.id);
            } else {
                focusAgent(agent.id);
            }
        });

        // Effet miroir Entrée/Sortie du survol vers le haut
        div.addEventListener('mouseenter', function() {
            const node = Array.from(scene.querySelectorAll('.org7-node--agent')).find(n => n.dataset.id == agent.id);
            if (node) node.classList.add('hovered');
        });
        div.addEventListener('mouseleave', function() {
            const node = Array.from(scene.querySelectorAll('.org7-node--agent')).find(n => n.dataset.id == agent.id);
            if (node) node.classList.remove('hovered');
        });
        
        agentList.appendChild(div);
    });
}

    /* ── INTERACTION : VERROUILLAGE CLIC & SCROLL DE L'AGENT ── */
    function focusAgent(id) {
        document.querySelectorAll('.org7-agent-row').forEach(r => r.classList.remove('focused'));
        document.querySelectorAll('.org7-node--agent').forEach(n => n.classList.remove('focused'));
        
        const row = document.getElementById('org7-agent-' + id);
        if (row) {
            row.classList.add('focused');
            row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        
        const node = Array.from(scene.querySelectorAll('.org7-node--agent')).find(n => n.dataset.id == id);
        if (node) {
            node.classList.add('focused');
        }
    }

    /* ── RENDU VUE ACCUEIL (SERVICES AUTOUR DE LA MAIRIE) ── */
    function showRoot() {
        currentView = 'root';
        clear();
        
        core.style.transform = '';
        resetCore('<div class="org7-core-main">Mairie de<br>Coulommiers</div>');
        srvItems.forEach(function(i){ i.classList.remove('active'); });

        const count   = srvItems.length;
        const stageH  = adaptStageHeight();
        const c       = { x: stage.offsetWidth / 2, y: stageH / 2 };
        const radius  = 185; 

        srvItems.forEach(function(item, i) {
            const g     = item.dataset.group;
            const color = item.dataset.color;
            const angle = (i * 2 * Math.PI / count) - Math.PI / 2;
            const nx    = Math.round(c.x + Math.cos(angle) * radius);
            const ny    = Math.round(c.y + Math.sin(angle) * radius);
            const d     = 20 * i + 10;

            drawLine(c.x, c.y, nx, ny, color, d);

            const initials = ini(g, 3);
            const el = makeNode(nx, ny, initials, color, 'service', g);
            popNode(el, d + 30);

            el.addEventListener('click', function() {
                setActive(g);
                stage.style.pointerEvents = 'none';
                fetch(ajaxUrl + '?action=get_department_agents&group=' + encodeURIComponent(g))
                    .then(r => r.json())
                    .then(res => {
                        morphToServiceWithData(el, g, color, angle, res.data || []);
                    })
                    .catch(() => stage.style.pointerEvents = 'auto');
            });
        });
    }

    /* ── RENDU VUE RECHERCHE GLOBALE ── */
    function showSearch(q) {
        currentView = 'search';
        clear();
        core.style.transform = '';
        resetCore('<div class="org7-core-child">Recherche</div>', 'service-mode', '#475569');

        fetch(ajaxUrl + '?action=get_department_agents&search=' + encodeURIComponent(q))
            .then(function(r){ return r.json(); })
            .then(function(res) {
                const data = res.data || [];

                // ❌ CAS 0 : Aucun résultat
                if (!data.length) {
                    agentList.innerHTML = '<div class="org7-empty">Aucun résultat.</div>';
                    return;
                }

                // 🎯 CAS 1 : UN SEUL RÉSULTAT -> Redirection automatique vers son service
                if (data.length === 1) {
                    const uniqueAgent = data[0];
                    console.log("🎯 Agent unique trouvé. Bascule automatique vers :", uniqueAgent.service);
                    
                    // On appelle la fonction qui gère l'affichage d'un service complet
                    displayServiceView(uniqueAgent.service); 
                    return; // On arrête le traitement ici, pas besoin de dessiner le cercle de recherche
                }

                // 👥 CAS 2 : PLUSIEURS RÉSULTATS -> On prépare le graphique en cercle
                const stageH = adaptStageHeight();
                const c      = { x: stage.offsetWidth / 2, y: stageH / 2 };
                
                const isLargeTeam = data.length > 15;
                const radius = isLargeTeam ? 215 : calcRadius(data.length);
                const edgeRadius = isLargeTeam ? 320 : radius + 90; 

                const parentX = c.x;
                const parentY = c.y - edgeRadius;

                // Ligne dessinée au bon endroit (après la définition de parentX/Y)
                drawLine(c.x, c.y, parentX, parentY, '#cbd5e1', 0);

                const pNode = document.createElement('div');
                pNode.className = 'org7-parent-badge pop';
                pNode.style.left = parentX + 'px';
                pNode.style.top  = parentY + 'px';
                pNode.innerHTML = '<span style="font-size:18px;margin-bottom:2px;">🏛️</span><span>Mairie de<br>Coulommiers</span><span class="org7-parent-back-lbl">↩ Retour</span>';
                pNode.dataset.label = "Retour à l'accueil";
                scene.appendChild(pNode);

                pNode.addEventListener('click', function() {
                    agentList.innerHTML = '<div class="org7-empty">Sélectionnez un service.</div>';
                    showRoot();
                });

                setupTooltip(pNode, pNode.dataset.label);
                
                // 💡 ON PASSE UN PARAMÈTRE "true" À LA FIN : Il prévient la fonction qu'on est en mode recherche
                renderAgentsOnly(data, '#1a3c6e', radius, c, true);
            });
    }

    function setActive(group) {
        srvItems.forEach(function(i){ i.classList.toggle('active', i.dataset.group === group); });
    }

    /* ── ÉCOUTEURS D'ÉVÉNEMENTS GÉNÉRAUX ── */
    core.addEventListener('click', function() {
        if (currentView === 'service') {
            agentList.innerHTML = '<div class="org7-empty">Sélectionnez un service.</div>';
            morphToRoot();
        }
    });

    srvItems.forEach(function(item, i) {
        item.addEventListener('click', function() {
            setActive(item.dataset.group);
            if (currentView === 'root') {
                const angle = (i * 2 * Math.PI / srvItems.length) - Math.PI / 2;
                const matchedNode = Array.from(scene.querySelectorAll('.org7-node--service')).find(n => n.dataset.label === item.dataset.group);
                if (matchedNode) {
                    stage.style.pointerEvents = 'none';
                    fetch(ajaxUrl + '?action=get_department_agents&group=' + encodeURIComponent(item.dataset.group))
                        .then(r => r.json())
                        .then(res => {
                            morphToServiceWithData(matchedNode, item.dataset.group, item.dataset.color, angle, res.data || []);
                        });
                }
            } else {
                displayServiceView(item.dataset.group, null);
            }
        });
    });

    searchEl.addEventListener('input', function() {
        clearTimeout(searchTimer);
        const q = this.value.trim();
        srvItems.forEach(function(i){
            i.style.display = i.dataset.group.toLowerCase().indexOf(q.toLowerCase()) !== -1 ? 'flex' : 'none';
        });
        if (!q) { showRoot(); return; }
        searchTimer = setTimeout(function(){ showSearch(q); }, 300);
    });

    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function(){ if (currentView === 'root') showRoot(); }, 150);
    });
    
    showRoot();
})();
</script>

<?php
    return ob_get_clean();
}

/* ==========================================================================
   2. REQUÊTE AJAX (RÉCUPÉRATION AGENTS)
   ========================================================================== */
add_action('wp_ajax_get_department_agents', 'intranet_ajax_get_department_agents');
add_action('wp_ajax_nopriv_get_department_agents', 'intranet_ajax_get_department_agents');

function intranet_ajax_get_department_agents() {
    global $wpdb;
    $table = $wpdb->prefix . 'intranet_organigramme';

    $group  = $_GET['group'] ?? '';
    $search = $_GET['search'] ?? '';
    $out    = [];

    if ($search) {
        // Cas 1 : Mode Recherche globale
        $like = '%' . $wpdb->esc_like($search) . '%';
        $res = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE nom LIKE %s OR prenom LIKE %s",
            $like, $like
        ), ARRAY_A);

        foreach ($res as $r) {
            $out[] = [
                'id'      => $r['id'],
                'name'    => $r['prenom'] . ' ' . $r['nom'],
                'email'   => $r['email'] ?? '',
                'service' => $r['service'] ?? '' // Remonte le service pour le déploiement auto
            ];
        }

    } elseif (!$group) {
        // Cas 2 : Aucun groupe spécifié (fallback sécurité)
        $res = $wpdb->get_results("SELECT * FROM $table", ARRAY_A);
        foreach ($res as $r) {
            $out[] = [
                'id'    => $r['id'],
                'name'  => $r['prenom'] . ' ' . $r['nom'],
                'email' => $r['email'] ?? ''
            ];
        }

    } else {
        // Cas 3 : Filtrage par Service (Clic sur l'organigramme ou la liste latérale)
        $like = '%' . $wpdb->esc_like($group) . '%';
        $res = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE service LIKE %s",
            $like
        ), ARRAY_A);

        foreach ($res as $r) {
            $out[] = [
                'id'    => $r['id'],
                'name'  => $r['prenom'] . ' ' . $r['nom'],
                'email' => $r['email'] ?? '',
                'phone'   => $r['telephone'] ?? '' // <-- Ligne à ajouter absolument dans les boucles PHP !
            ];
        }
    }

    // Envoi de la réponse unifiée au script JS
    wp_send_json_success($out);
}