const mapContainer = document.querySelector('[data-company-map]');

if (mapContainer) {
    const status = mapContainer.querySelector('[data-map-status]');
    const detail = mapContainer.querySelector('[data-map-detail]');
    const stateSections = [...detail.querySelectorAll('[data-map-state]')];
    const companyCounts = new Map(stateSections.map((section) => [
        section.dataset.mapState,
        Number(section.dataset.companyCount),
    ]));
    const stateLayers = new Map();
    let selectedLayer = null;
    let boundariesLayer = null;

    const stateAliases = {
        'Pulau Pinang': 'Penang',
        'W.P. Kuala Lumpur': 'Kuala Lumpur',
        'W.P. Labuan': 'Labuan',
        'W.P. Putrajaya': 'Putrajaya',
    };

    const stateColors = {
        Johor: '#d78f72',
        Kedah: '#e0ba70',
        Kelantan: '#87ada4',
        'Kuala Lumpur': '#a7a0c8',
        Labuan: '#d49bac',
        Melaka: '#e2aa78',
        'Negeri Sembilan': '#b4a3cb',
        Pahang: '#90ad7c',
        Penang: '#86abc2',
        Perak: '#c6a477',
        Perlis: '#c895a4',
        Putrajaya: '#85b9ad',
        Sabah: '#83abb3',
        Sarawak: '#c3b18a',
        Selangor: '#a3b87b',
        Terengganu: '#b6a2ca',
    };

    function selectState(state) {
        if (selectedLayer) {
            boundariesLayer.resetStyle(selectedLayer);
        }

        selectedLayer = stateLayers.get(state);
        selectedLayer.setStyle({ color: '#243e32', weight: 3 });
        selectedLayer.bringToFront();

        stateSections.forEach((section) => {
            section.hidden = section.dataset.mapState !== state;
        });

        detail.hidden = false;
        if (window.matchMedia('(max-width: 760px)').matches) {
            detail.scrollIntoView({ block: 'nearest' });
        }
    }

    mapContainer.querySelector('[data-map-close]').addEventListener('click', () => {
        detail.hidden = true;
        if (selectedLayer) {
            boundariesLayer.resetStyle(selectedLayer);
            selectedLayer = null;
        }
    });

    if (window.L) {
        const map = L.map('malaysia-company-map', {
            zoomSnap: 0.1,
            zoomControl: false,
            dragging: false,
            scrollWheelZoom: false,
            doubleClickZoom: false,
            touchZoom: false,
            boxZoom: false,
            keyboard: false,
            attributionControl: false,
        });

        fetch('/malaysia-states.geojson')
            .then((response) => {
                if (!response.ok) {
                    throw new Error('Malaysia state boundaries could not be loaded.');
                }

                return response.json();
            })
            .then((boundaries) => {
                boundariesLayer = L.geoJSON(boundaries, {
                    style(feature) {
                        const state = stateAliases[feature.properties.state] || feature.properties.state;

                        return {
                            color: '#607e6c',
                            weight: 1.5,
                            fillColor: stateColors[state],
                            fillOpacity: 1,
                        };
                    },
                    onEachFeature(feature, layer) {
                        const state = stateAliases[feature.properties.state] || feature.properties.state;
                        stateLayers.set(state, layer);
                        layer.bindTooltip(state, { sticky: true });
                        layer.on('click', () => selectState(state));
                    },
                }).addTo(map);

                const fitMap = () => {
                    map.invalidateSize();
                    map.fitBounds(boundariesLayer.getBounds(), { padding: [8, 8], animate: false });
                };

                fitMap();
                status.hidden = true;

                boundariesLayer.eachLayer((layer) => {
                    const state = stateAliases[layer.feature.properties.state] || layer.feature.properties.state;
                    const shape = layer.getElement();

                    if (shape) {
                        shape.setAttribute('tabindex', '0');
                        shape.setAttribute('role', 'button');
                        shape.setAttribute('aria-label', 'View companies in ' + state);
                        shape.addEventListener('keydown', (event) => {
                            if (event.key === 'Enter' || event.key === ' ') {
                                event.preventDefault();
                                selectState(state);
                            }
                        });
                    }

                    const count = companyCounts.get(state) || 0;
                    if (count > 0) {
                        L.marker(layer.getBounds().getCenter(), {
                            icon: L.divIcon({
                                className: 'company-map-pin',
                                html: '<span>' + count + '</span>',
                                iconSize: [38, 44],
                                iconAnchor: [19, 44],
                            }),
                            title: count + (count === 1 ? ' approved company in ' : ' approved companies in ') + state,
                        }).addTo(map).on('click', () => selectState(state));
                    }
                });

                if ('ResizeObserver' in window) {
                    new ResizeObserver(fitMap).observe(mapContainer.querySelector('.hero-map-canvas'));
                } else {
                    window.addEventListener('resize', fitMap);
                }
            })
            .catch((error) => {
                console.error('EcoCycle state map failed to load.', error);
                status.textContent = 'Map unavailable. Please refresh the page.';
            });
    } else {
        status.textContent = 'Map unavailable. Please refresh the page.';
    }
}
