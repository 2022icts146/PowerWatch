document.addEventListener('DOMContentLoaded', function () {
    /* 1. INTERACTIVE MAP WITH FILTERS & AREA ZOOM */
    const mapEl = document.getElementById('map');
    if (mapEl && typeof L !== 'undefined') {
        const map = L.map('map').setView([9.2, 80.2], 8);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const markerLayer = L.layerGroup().addTo(map);

        function renderMapMarkers(filter) {
            markerLayer.clearLayers();
            const seenCoords = {};
            const incidents = window.mapIncidents || [];
            const statusLabels = window.mapStatusLabels || {};
            const popupLabels = window.mapPopupLabels || {};
            const issueLabels = popupLabels.issue_labels || {};

            incidents.forEach(function (i) {
                if (!i.latitude || !i.longitude) return;
                const group = i.filter_group || (
                    ['community_restored', 'resolved'].includes(i.status)
                        ? 'restored'
                        : (i.status === 'possible_restoration' ? 'possible' : 'active')
                );
                if (filter && filter !== 'all' && group !== filter) return;

                const baseLat = Number(i.latitude);
                const baseLng = Number(i.longitude);
                const key = baseLat.toFixed(5) + ',' + baseLng.toFixed(5);
                const idx = seenCoords[key] || 0;
                seenCoords[key] = idx + 1;

                let lat = baseLat;
                let lng = baseLng;
                if (idx > 0) {
                    const angle = (idx * 2.399963);
                    const radius = 0.008 * Math.sqrt(idx);
                    lat += Math.sin(angle) * radius;
                    lng += Math.cos(angle) * radius;
                }

                const color = ['community_restored', 'resolved'].includes(i.status)
                    ? 'green'
                    : (i.status === 'possible_restoration' ? 'orange' : 'red');

                const marker = L.circleMarker([lat, lng], {
                    radius: 10,
                    color: color,
                    fillOpacity: 0.75
                }).addTo(markerLayer);

                const reportCount = Math.max(1, Number(i.report_count) || 1);
                const confirmText = reportCount === 1
                    ? (popupLabels.confirmation_singular || '1 confirmation')
                    : String(popupLabels.confirmation_plural || '%d confirmations').replace('%d', String(reportCount));
                const confKey = reportCount >= 5 ? 'confidence_high' : (reportCount >= 2 ? 'confidence_medium' : 'confidence_low');
                const confText = popupLabels[confKey] || '';

                const popup = document.createElement('div');
                const title = document.createElement('b');
                title.textContent = String(i.area_display || i.area_name || '');
                const status = document.createElement('span');
                const statusKey = String(i.status ?? '');
                status.textContent = statusLabels[statusKey] || statusKey.replace(/_/g, ' ');
                const confirmEl = document.createElement('small');
                confirmEl.className = 'map-confirm';
                confirmEl.textContent = confirmText + (confText ? ' · ' + confText : '');

                const outageVotes = Number(i.outage_votes) || 0;
                const restoredVotes = Number(i.restored_votes) || 0;
                const voteEl = document.createElement('small');
                voteEl.className = 'map-votes';
                voteEl.textContent =
                    '⚡ ' + (popupLabels.vote_outage_label || 'No power') + ': ' + outageVotes +
                    '  ·  ✅ ' + (popupLabels.vote_restored_label || 'Power back') + ': ' + restoredVotes;

                popup.appendChild(title);
                popup.appendChild(document.createElement('br'));
                popup.appendChild(status);
                popup.appendChild(confirmEl);

                if (i.issue_tag && issueLabels[i.issue_tag]) {
                    const tagEl = document.createElement('small');
                    tagEl.className = 'map-issue';
                    tagEl.textContent = '🏷️ ' + issueLabels[i.issue_tag];
                    popup.appendChild(tagEl);
                }

                if (outageVotes > 0 || restoredVotes > 0) {
                    popup.appendChild(voteEl);
                }

                if (i.time_label) {
                    const timeEl = document.createElement('small');
                    timeEl.className = 'map-time';
                    timeEl.textContent = '🕒 ' + String(i.time_label);
                    popup.appendChild(timeEl);
                }

                if (i.last_updated_label) {
                    const updEl = document.createElement('small');
                    updEl.className = 'map-time';
                    updEl.textContent = String(i.last_updated_label);
                    popup.appendChild(updEl);
                }

                if (i.is_stale && popupLabels.stale_update_note) {
                    const staleEl = document.createElement('small');
                    staleEl.className = 'map-stale';
                    staleEl.textContent = '⚠️ ' + String(popupLabels.stale_update_note);
                    popup.appendChild(staleEl);
                }

                const desc = document.createElement('span');
                desc.textContent = String(i.description ?? '');
                popup.appendChild(desc);

                marker.bindPopup(popup);
            });
        }

        renderMapMarkers('all');

        const mapFilterBar = document.querySelector('.filter-bar[data-filter-scope="map"]');
        if (mapFilterBar) {
            mapFilterBar.querySelectorAll('.filter-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    mapFilterBar.querySelectorAll('.filter-btn').forEach(function (b) {
                        b.classList.remove('active');
                    });
                    btn.classList.add('active');
                    renderMapMarkers(btn.getAttribute('data-filter') || 'all');
                });
            });
        }

        const zoomSelect = document.getElementById('map-area-zoom');
        if (zoomSelect) {
            zoomSelect.addEventListener('change', function () {
                const val = zoomSelect.value;
                if (!val) {
                    map.setView([9.2, 80.2], 8);
                    return;
                }
                const parts = val.split(',');
                const lat = Number(parts[0]);
                const lng = Number(parts[1]);
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    map.flyTo([lat, lng], 12, { duration: 0.7 });
                }
            });
        }
    }

    /* 2. DASHBOARD FILTER PILLS */
    const dashFilterBar = document.querySelector('.filter-bar[data-filter-scope="dashboard"]');
    if (dashFilterBar) {
        const cards = document.querySelectorAll('#dashboard-incidents .incident-card');
        const emptyEl = document.getElementById('dashboard-filter-empty');
        dashFilterBar.querySelectorAll('.filter-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const filter = btn.getAttribute('data-filter') || 'all';
                dashFilterBar.querySelectorAll('.filter-btn').forEach(function (b) {
                    b.classList.remove('active');
                });
                btn.classList.add('active');
                let visible = 0;
                cards.forEach(function (card) {
                    const group = card.getAttribute('data-group') || 'active';
                    const show = (filter === 'all' || group === filter);
                    card.hidden = !show;
                    if (show) visible++;
                });
                if (emptyEl) {
                    emptyEl.hidden = (visible > 0);
                }
            });
        });
    }

    /* 3. REPORT PAGE SAFETY ALERT FOR DANGEROUS TAGS */
    const safetyAlert = document.getElementById('safety-alert');
    const tagInputs = document.querySelectorAll('input[name="issue_tag"]');
    if (safetyAlert && tagInputs.length > 0) {
        tagInputs.forEach(function (input) {
            input.addEventListener('change', function () {
                const isDanger = input.getAttribute('data-danger') === '1' && input.checked;
                safetyAlert.hidden = !isDanger;
            });
        });
    }

    /* 4. ONE-CLICK COPY SHARE UPDATE */
    document.querySelectorAll('.copy-share-btn').forEach(function (btn) {
        const originalText = btn.textContent;
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-share') || '';
            const copiedLabel = btn.getAttribute('data-copied-label') || 'Copied!';
            function markCopied() {
                btn.textContent = '✅ ' + copiedLabel;
                btn.classList.add('copied');
                setTimeout(function () {
                    btn.textContent = originalText;
                    btn.classList.remove('copied');
                }, 1800);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(markCopied).catch(function () {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); markCopied(); } catch (e) {}
                    document.body.removeChild(ta);
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); markCopied(); } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    });

    /* 5. ANALYTICS BAR CHART (CHART.JS) */
    const chartCanvas = document.getElementById('analyticsChart');
    if (chartCanvas && window.analyticsChartData && typeof Chart !== 'undefined') {
        const d = window.analyticsChartData;
        new Chart(chartCanvas, {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [
                    {
                        label: d.activeLabel || 'Active',
                        data: d.active,
                        backgroundColor: '#d92d20',
                        borderRadius: 6
                    },
                    {
                        label: d.restoredLabel || 'Restored',
                        data: d.restored,
                        backgroundColor: '#12b76a',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    x: { stacked: true },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        suggestedMax: 5,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    /* 6. LIVE-UPDATING DURATION & LAST UPDATED LABELS */
    const timeLabels = window.liveTimeLabels;
    if (timeLabels) {
        function fmtAgo(tsSec) {
            const diff = Math.max(0, Math.floor(Date.now() / 1000) - tsSec);
            if (diff < 60) return timeLabels.just_now || 'just now';
            if (diff < 3600) {
                const m = Math.floor(diff / 60);
                return m === 1
                    ? (timeLabels.min_ago_singular || '1 minute ago')
                    : String(timeLabels.mins_ago || '%d minutes ago').replace('%d', String(m));
            }
            if (diff < 86400) {
                const h = Math.floor(diff / 3600);
                return h === 1
                    ? (timeLabels.hour_ago_singular || '1 hour ago')
                    : String(timeLabels.hours_ago || '%d hours ago').replace('%d', String(h));
            }
            const d = Math.floor(diff / 86400);
            return d === 1
                ? (timeLabels.day_ago_singular || '1 day ago')
                : String(timeLabels.days_ago || '%d days ago').replace('%d', String(d));
        }

        function fmtDuration(startSec, endSec) {
            const mins = Math.max(1, Math.round((endSec - startSec) / 60));
            if (mins < 60) {
                return mins === 1
                    ? (timeLabels.duration_min_singular || '1 minute')
                    : String(timeLabels.duration_mins || '%d minutes').replace('%d', String(mins));
            }
            const hrs = Math.floor(mins / 60);
            const rem = mins % 60;
            const hText = hrs === 1
                ? (timeLabels.duration_hour_singular || '1 hour')
                : String(timeLabels.duration_hours || '%d hours').replace('%d', String(hrs));
            if (rem === 0) return hText;
            const mText = rem === 1
                ? (timeLabels.duration_min_singular || '1 minute')
                : String(timeLabels.duration_mins || '%d minutes').replace('%d', String(rem));
            return String(timeLabels.duration_hours_mins || '%s %s').replace('%s', hText).replace('%s', mText);
        }

        function refreshLiveTimes() {
            document.querySelectorAll('.live-duration').forEach(function (el) {
                const createdTs = Number(el.getAttribute('data-created-ts')) || 0;
                const updatedTs = Number(el.getAttribute('data-updated-ts')) || createdTs;
                const status = el.getAttribute('data-status') || '';
                if (!createdTs) return;
                if (status === 'community_restored' || status === 'resolved') {
                    el.textContent = '🕒 ' + String(timeLabels.lasted_duration || 'Lasted %s').replace('%s', fmtDuration(createdTs, updatedTs));
                } else {
                    el.textContent = '🕒 ' + String(timeLabels.started_ago || 'Started %s').replace('%s', fmtAgo(createdTs));
                }
            });
            document.querySelectorAll('.live-updated').forEach(function (el) {
                const updatedTs = Number(el.getAttribute('data-updated-ts')) || 0;
                if (!updatedTs) return;
                el.textContent = String(timeLabels.last_updated_ago || 'Last updated %s').replace('%s', fmtAgo(updatedTs));
            });
            document.querySelectorAll('.live-ago').forEach(function (el) {
                const updatedTs = Number(el.getAttribute('data-updated-ts')) || 0;
                if (!updatedTs) return;
                el.textContent = fmtAgo(updatedTs);
            });
        }

        refreshLiveTimes();
        setInterval(refreshLiveTimes, 30000);
    }

    /* 7. CONFIRMATION DIALOGS FOR DESTRUCTIVE ACTIONS */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    /* 8. LIGHTWEIGHT PWA SERVICE WORKER */
    if ('serviceWorker' in navigator) {
        const swScript = document.querySelector('script[src*="/assets/js/app.js"]');
        if (swScript) {
            const cleanSrc = swScript.getAttribute('src').split('?')[0];
            const swUrl = cleanSrc.replace('/assets/js/app.js', '/sw.js');
            navigator.serviceWorker.register(swUrl).catch(function () {});
        }
    }
});