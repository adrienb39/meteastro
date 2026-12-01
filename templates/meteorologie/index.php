<?php
$posts = $posts ?? [];
$escape = static fn($value): string => htmlspecialchars(
    html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&family=JetBrains+Mono&display=swap"
    rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    :root {
        --bg-dark: #06090f;
        --panel-bg: rgba(13, 17, 23, .85);
        --accent: #00d2ff;
        --danger: #ff4d4d;
        --glass-border: rgba(255, 255, 255, .08);
        --text-main: #e6edf3
    }

    .meteorologie-page {
        position: relative;
        isolation: isolate;
        min-height: 100vh;
        background: var(--bg-dark);
        color: var(--text-main);
        font-family: 'Plus Jakarta Sans', sans-serif;
        overflow: visible
    }

    .weather-bg {
        position: fixed;
        inset: 0;
        z-index: 0;
        transition: all 1.5s ease-in-out;
        background: #06090f;
        z-index: -1
    }

    .bg-overlay {
        position: absolute;
        inset: 0;
        background: radial-gradient(circle, rgba(6, 9, 15, .4), rgba(6, 9, 15, 1))
    }

    .meteorologie-content {
        position: relative;
        z-index: 1
    }

    .main-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 20px;
        padding: 20px;
        max-width: 1800px;
        margin: 0 auto
    }

    .map {
        height: 600px;
        border-radius: 24px;
        border: 1px solid var(--glass-border);
        z-index: 1
    }

    .widget {
        background: var(--panel-bg);
        border: 1px solid var(--glass-border);
        border-radius: 24px;
        padding: 25px;
        backdrop-filter: blur(12px)
    }

    .search-box {
        width: 100%;
        padding: 15px 20px;
        border-radius: 15px;
        background: rgba(0, 0, 0, .5);
        border: 1px solid var(--glass-border);
        color: #fff;
        margin-bottom: 20px;
        font-size: 1rem;
        outline: none
    }

    .search-box:focus {
        border-color: var(--accent)
    }

    .risk-badge {
        display: inline-block;
        padding: 6px 15px;
        border-radius: 50px;
        font-size: .7rem;
        font-weight: 800;
        margin-bottom: 15px;
        text-transform: uppercase
    }

    .risk-low {
        background: #238636;
        color: #fff
    }

    .risk-high {
        background: var(--danger);
        color: #fff;
        box-shadow: 0 0 15px var(--danger)
    }

    .temp-main {
        font-size: 4rem;
        font-weight: 800;
        color: var(--accent)
    }

    .forecast-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 10px;
        margin-top: 15px
    }

    .forecast-day {
        background: rgba(255, 255, 255, .05);
        padding: 12px;
        border-radius: 18px;
        text-align: center;
        font-size: .8rem
    }

    .report-item {
        padding: 15px;
        border-bottom: 1px solid var(--glass-border);
        cursor: pointer;
        transition: .2s
    }

    .report-item:hover {
        background: rgba(255, 255, 255, .05);
        border-radius: 12px
    }

    @media(max-width:1100px) {
        .main-grid {
            grid-template-columns: 1fr
        }
    }

    @media(max-width:600px) {
        .forecast-grid {
            grid-template-columns: repeat(2, 1fr)
        }

        .main-grid {
            padding: 10px
        }

        .map {
            height: 420px
        }
    }
</style>
<div class="meteorologie-page">
    <div id="weather-bg" class="weather-bg">
        <div class="bg-overlay"></div>
        <div id="particles-container"></div>
        <div class="sun-glow"></div>
    </div>
    <div class="meteorologie-content">
        <header class="weather-hero">
            <p class="weather-hero-kicker" id="weather-live-state" role="status" aria-live="polite">Météo locale en direct</p>
            <div class="weather-hero-content">
                <div>
                    <h1>Météo en direct</h1>
                    <p>Recherchez un lieu ou utilisez votre position pour consulter les conditions et les prévisions locales.</p>
                </div>
                <span class="weather-live-badge"><i class="fa-solid fa-satellite-dish"></i> Carte interactive</span>
            </div>
            <div class="weather-hero-controls">
                <span id="weather-last-updated" class="weather-last-updated" role="status" aria-live="polite">Recherchez une ville pour commencer.</span>
                <div class="weather-hero-actions">
                    <div class="weather-unit-switch" role="group" aria-label="Unité de température">
                        <button type="button" class="weather-unit-button is-selected" data-temperature-unit="C"
                            aria-pressed="true">°C</button>
                        <button type="button" class="weather-unit-button" data-temperature-unit="F"
                            aria-pressed="false">°F</button>
                    </div>
                    <button id="weather-location-button" class="weather-action-button" type="button">
                        <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Ma position
                    </button>
                    <button id="weather-refresh-button" class="weather-action-button" type="button" disabled>
                        <i class="fa-solid fa-rotate" aria-hidden="true"></i> Actualiser
                    </button>
                </div>
            </div>
        </header>

        <div class="main-grid">
            <div class="left-col">
                <section class="weather-map-panel">
                    <div class="weather-section-heading">
                        <div>
                            <h2><i class="fa-solid fa-map-location-dot me-2"></i>Carte météorologique</h2>
                            <p>Choisissez une couche pour explorer les précipitations ou le vent.</p>
                        </div>
                        <span class="weather-live-badge">Vue mondiale</span>
                    </div>
                    <div id="map" class="map" role="application" aria-label="Carte interactive des conditions météorologiques"></div>
                </section>

                <section class="widget forecast-panel">
                    <div class="weather-section-heading">
                        <div>
                            <h2><i class="fa-solid fa-calendar-days me-2"></i>Prévisions à cinq jours</h2>
                            <p>Un aperçu des tendances météo à venir.</p>
                        </div>
                    </div>
                    <div class="forecast-grid" id="forecast-container">
                        <p class="forecast-empty">Recherchez une ville pour afficher les prévisions.</p>
                    </div>
                </section>
            </div>
            <div class="sidebar">
                <section class="widget current-weather">
                    <form id="weather-search-form" class="weather-search">
                        <label class="visually-hidden" for="city-search">Rechercher une ville</label>
                        <div class="weather-search-field">
                            <input type="search" id="city-search" class="search-box"
                                placeholder="Rechercher une ville (ex. Lyon)" autocomplete="off" required
                                role="combobox" aria-autocomplete="list" aria-expanded="false"
                                aria-controls="city-suggestions">
                            <ul id="city-suggestions" class="city-suggestions" role="listbox"
                                aria-label="Suggestions de villes" hidden></ul>
                        </div>
                        <button class="weather-search-button" type="submit" aria-label="Afficher la météo">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </form>
                    <p class="geo-attribution">Suggestions par <a href="https://photon.komoot.io/"
                            target="_blank" rel="noopener noreferrer">Photon</a> · © OpenStreetMap</p>
                    <div id="city-suggestion-status" class="city-suggestion-status" role="status"
                        aria-live="polite"></div>
                    <div id="weather-display">
                        <div id="risk-badge" class="risk-badge risk-low">En attente d'une ville</div>
                        <h2 id="city-name" class="weather-city-name">--</h2>
                        <p id="weather-desc" class="weather-description">Saisissez une ville pour consulter les conditions.</p>
                        <div class="weather-temperature-row">
                            <div class="temp-main"><span id="main-temp">--</span><span aria-hidden="true">°</span></div>
                            <img id="weather-icon" alt="Icône des conditions météorologiques">
                        </div>
                        <div class="weather-metrics">
                            <div class="weather-metric">
                                <i class="fa-solid fa-wind" aria-hidden="true"></i> Vent
                                <span><span id="val-wind">--</span> km/h</span>
                            </div>
                            <div class="weather-metric">
                                <i class="fa-solid fa-droplet" aria-hidden="true"></i> Humidité
                                <span><span id="val-hum">--</span>%</span>
                            </div>
                            <div class="weather-metric">
                                <i class="fa-solid fa-temperature-half" aria-hidden="true"></i> Ressenti
                                <span><span id="val-feels-like">--</span><span data-temperature-symbol>°C</span></span>
                            </div>
                            <div class="weather-metric">
                                <i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Pression
                                <span><span id="val-pressure">--</span> hPa</span>
                            </div>
                        </div>
                        <div class="weather-sun-times">
                            <div><i class="fa-solid fa-sun" aria-hidden="true"></i> Lever <time id="sunrise-time">--:--</time></div>
                            <div><i class="fa-solid fa-moon" aria-hidden="true"></i> Coucher <time id="sunset-time">--:--</time></div>
                        </div>
                    </div>
                </section>

                <section class="widget community-feed">
                    <div class="weather-section-heading">
                        <div>
                            <h2><i class="fa-solid fa-tower-broadcast me-2"></i>Flux communauté</h2>
                            <p>Dernières observations publiées.</p>
                        </div>
                    </div>
                    <div class="community-feed-list">
                        <?php if (empty($posts)): ?>
                            <p class="forecast-empty">Aucune observation publiée pour le moment.</p>
                        <?php else: ?>
                            <?php foreach ($posts as $post): ?>
                                <a class="report-item" href="/meteorologie/<?= $post['id'] ?>"
                                    data-title="<?= $escape($post['title_contenu']) ?>"
                                    data-author="<?= $escape($post['name']) ?>"
                                    data-date="<?= $post['date_meteorologie'] instanceof DateTimeInterface ? $post['date_meteorologie']->format('d M Y') : $escape($post['date_meteorologie']) ?>"
                                    data-body="<?= $escape(nl2br($post['contenu'])) ?>">
                                    <div class="report-thumbnail">
                                        <img src="/uploads/<?= $escape($post['filename']) ?>" alt="" loading="lazy">
                                    </div>
                                    <div class="report-copy">
                                        <div class="report-title"><?= $escape($post['title_contenu']) ?></div>
                                        <div class="report-author">Par <?= $escape($post['name']) ?></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const API_KEY = '35435894e047a1125ad6ef5ff1425ed6';
    const DEFAULT_CITY = '';
    const map = L.map('map', { zoomControl: false }).setView([46.6, 1.8], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
    }).addTo(map);

    const layers = {
        'Précipitations': L.tileLayer(`https://tile.openweathermap.org/map/precipitation_new/{z}/{x}/{y}.png?appid=${API_KEY}`),
        'Vent': L.tileLayer(`https://tile.openweathermap.org/map/wind_new/{z}/{x}/{y}.png?appid=${API_KEY}`)
    };
    layers['Précipitations'].addTo(map);
    L.control.layers(null, layers, { collapsed: false, position: 'topright' }).addTo(map);

    let temperatureUnit = 'C';
    let currentWeather = null;
    let currentForecast = null;
    let lastWeatherRequest = null;
    let weatherRequestController = null;
    let lightningInterval;

    function updateDynamicBackground(condition) {
        const background = document.getElementById('weather-bg');
        const particles = document.getElementById('particles-container');
        particles.replaceChildren();
        clearInterval(lightningInterval);
        background.style.filter = 'none';

        const colors = {
            Thunderstorm: 'linear-gradient(180deg,#0f0c29,#302b63 50%,#24243e)',
            Rain: 'linear-gradient(180deg,#203a43,#2c5364)',
            Drizzle: 'linear-gradient(180deg,#203a43,#2c5364)',
            Snow: 'linear-gradient(180deg,#e6dada,#274046)',
            Clear: 'radial-gradient(circle at 50% -10%,#ffcc00,#ff9500 20%,#06090f 70%)',
            Clouds: 'linear-gradient(180deg,#3c3c3c,#111)'
        };
        background.style.background = colors[condition] || '#06090f';

        if (['Rain', 'Drizzle', 'Thunderstorm'].includes(condition)) {
            createParticles(particles, 'rain', condition === 'Thunderstorm' ? 80 : 120);
        } else if (condition === 'Snow') {
            createParticles(particles, 'snow', 100);
        } else if (condition === 'Clear') {
            createParticles(particles, 'star', 30);
        }

        if (condition === 'Thunderstorm') {
            lightningInterval = setInterval(() => {
                if (Math.random() > 0.93) {
                    background.style.filter = 'brightness(4) saturate(2)';
                    setTimeout(() => background.style.filter = 'none', 200);
                }
            }, 1000);
        }
    }

    function createParticles(container, type, count) {
        for (let index = 0; index < count; index++) {
            const particle = document.createElement('div');
            particle.style.cssText = `position:absolute;left:${Math.random() * 100}%;top:-5%;pointer-events:none;`;

            if (type === 'rain') {
                particle.style.cssText += 'width:1px;height:25px;background:rgba(255,255,255,.3);';
                particle.animate(
                    [{ transform: 'translateY(0)' }, { transform: 'translateY(105vh)' }],
                    { duration: 500 + Math.random() * 1000, iterations: Infinity }
                );
            } else if (type === 'snow') {
                const size = 2 + Math.random() * 6;
                particle.style.cssText += `width:${size}px;height:${size}px;background:#fff;border-radius:50%;`;
                particle.animate(
                    [{ transform: 'translate(0,0)' }, { transform: `translate(${Math.random() * 100 - 50}px,105vh)` }],
                    { duration: 3000 + Math.random() * 3000, iterations: Infinity }
                );
            } else {
                particle.style.cssText += `top:${Math.random() * 100}%;width:2px;height:2px;background:#fff;`;
                particle.animate(
                    [{ opacity: 0.2 }, { opacity: 1 }, { opacity: 0.2 }],
                    { duration: 2000, iterations: Infinity }
                );
            }

            container.appendChild(particle);
        }
    }

    function formatTemperature(celsius) {
        const temperature = temperatureUnit === 'F' ? (celsius * 9 / 5) + 32 : celsius;
        return Math.round(temperature);
    }

    function renderForecast(forecast, timezoneOffset) {
        const days = new Map();
        forecast.list.forEach(item => {
            const localDate = new Date((item.dt + timezoneOffset) * 1000);
            const dateKey = localDate.toISOString().slice(0, 10);
            const localHour = localDate.getUTCHours();
            const distanceFromMidday = Math.abs(localHour - 12);
            const day = days.get(dateKey) || {
                min: Number.POSITIVE_INFINITY,
                max: Number.NEGATIVE_INFINITY,
                representative: item,
                representativeDistance: Number.POSITIVE_INFINITY
            };

            day.min = Math.min(day.min, item.main.temp_min ?? item.main.temp);
            day.max = Math.max(day.max, item.main.temp_max ?? item.main.temp);
            if (distanceFromMidday < day.representativeDistance) {
                day.representative = item;
                day.representativeDistance = distanceFromMidday;
            }
            days.set(dateKey, day);
        });

        const forecastContainer = document.getElementById('forecast-container');
        const cards = Array.from(days.entries()).slice(0, 5).map(([dateKey, day]) => {
            const card = document.createElement('div');
            card.className = 'forecast-day';

            const date = document.createElement('div');
            date.className = 'forecast-day-name';
            date.textContent = new Date(`${dateKey}T12:00:00Z`)
                .toLocaleDateString('fr-FR', {
                    weekday: 'short',
                    day: 'numeric',
                    month: 'short',
                    timeZone: 'UTC'
                })
                .toUpperCase();

            const icon = document.createElement('img');
            icon.src = `https://openweathermap.org/img/wn/${day.representative.weather[0].icon}.png`;
            icon.alt = '';
            icon.loading = 'lazy';
            icon.title = day.representative.weather[0].description;

            const description = document.createElement('span');
            description.className = 'visually-hidden';
            description.textContent = day.representative.weather[0].description;

            const range = document.createElement('div');
            range.className = 'forecast-range';
            const unitName = temperatureUnit === 'F' ? 'degrés Fahrenheit' : 'degrés Celsius';
            range.setAttribute(
                'aria-label',
                `Maximum ${formatTemperature(day.max)} ${unitName}, minimum ${formatTemperature(day.min)} ${unitName}`
            );

            const maximum = document.createElement('span');
            maximum.className = 'forecast-temperature';
            maximum.textContent = `${formatTemperature(day.max)}°`;

            const minimum = document.createElement('span');
            minimum.className = 'forecast-temperature-min';
            minimum.textContent = `${formatTemperature(day.min)}°`;

            range.append(maximum, minimum);
            card.append(date, icon, description, range);
            return card;
        });

        forecastContainer.replaceChildren(...cards);
    }

    function updateTemperatureDisplays() {
        document.querySelectorAll('[data-temperature-unit]').forEach(button => {
            const selected = button.dataset.temperatureUnit === temperatureUnit;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        document.querySelectorAll('[data-temperature-symbol]').forEach(symbol => {
            symbol.textContent = `°${temperatureUnit}`;
        });

        if (!currentWeather || !currentForecast) return;

        document.getElementById('main-temp').textContent = formatTemperature(currentWeather.main.temp);
        document.getElementById('val-feels-like').textContent = formatTemperature(currentWeather.main.feels_like);
        renderForecast(currentForecast, currentWeather.timezone || currentForecast.city?.timezone || 0);
    }

    function formatLocalTime(timestamp, timezoneOffset) {
        return new Date((timestamp + timezoneOffset) * 1000).toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'UTC'
        });
    }

    async function fetchWeather(city = '', coordinates = null) {
        const query = city.trim() || DEFAULT_CITY;
        if (!query && !coordinates) return;

        weatherRequestController?.abort();
        const controller = new AbortController();
        weatherRequestController = controller;
        let timedOut = false;
        const requestTimeout = window.setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, 12000);
        lastWeatherRequest = {
            city: query,
            coordinates: coordinates ? { lat: coordinates.lat, lon: coordinates.lon } : null
        };
        document.getElementById('weather-last-updated').textContent = 'Mise à jour des conditions…';
        document.getElementById('weather-live-state').textContent = 'Chargement des données météo';
        document.getElementById('weather-refresh-button').disabled = true;

        try {
            const params = new URLSearchParams();
            if (coordinates) {
                params.set('lat', coordinates.lat);
                params.set('lon', coordinates.lon);
            } else {
                params.set('q', query);
            }
            params.set('units', 'metric');
            params.set('lang', 'fr');
            params.set('appid', API_KEY);

            const [weatherResponse, forecastResponse] = await Promise.all([
                fetch(`https://api.openweathermap.org/data/2.5/weather?${params}`, { signal: controller.signal }),
                fetch(`https://api.openweathermap.org/data/2.5/forecast?${params}`, { signal: controller.signal })
            ]);
            const [weather, forecast] = await Promise.all([
                weatherResponse.json(),
                forecastResponse.json()
            ]);

            if (controller.signal.aborted) return;

            if (!weatherResponse.ok || String(weather.cod) !== '200') {
                throw new Error(weather.message || 'Impossible de récupérer la météo pour cette ville.');
            }
            if (!forecastResponse.ok || !Array.isArray(forecast.list)) {
                throw new Error(forecast.message || 'Impossible de récupérer les prévisions.');
            }

            if (!weather.main || !weather.sys || !weather.weather?.[0] || !weather.coord) {
                throw new Error('Les données météo reçues sont incomplètes.');
            }

            currentWeather = weather;
            currentForecast = forecast;
            document.getElementById('city-name').textContent = weather.sys.country
                ? `${weather.name}, ${weather.sys.country}`
                : weather.name;
            document.getElementById('weather-desc').textContent = weather.weather[0].description;
            document.getElementById('weather-icon').src = `https://openweathermap.org/img/wn/${weather.weather[0].icon}@4x.png`;
            document.getElementById('val-wind').textContent = Math.round(weather.wind.speed * 3.6);
            document.getElementById('val-hum').textContent = weather.main.humidity;
            document.getElementById('val-pressure').textContent = weather.main.pressure;
            document.getElementById('sunrise-time').textContent = formatLocalTime(weather.sys.sunrise, weather.timezone);
            document.getElementById('sunset-time').textContent = formatLocalTime(weather.sys.sunset, weather.timezone);
            updateTemperatureDisplays();

            const badge = document.getElementById('risk-badge');
            const isRisky = weather.weather[0].main === 'Thunderstorm' || weather.wind.speed > 15;
            badge.textContent = isRisky ? 'Alerte météo' : 'Situation calme';
            badge.className = `risk-badge ${isRisky ? 'risk-high' : 'risk-low'}`;

            map.flyTo([weather.coord.lat, weather.coord.lon], 10);
            updateDynamicBackground(weather.weather[0].main);

            document.getElementById('weather-live-state').textContent = 'Conditions météo actualisées';
            document.getElementById('weather-last-updated').textContent = `Dernière mise à jour à ${
                new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
            }`;
            citySuggestionStatus.textContent = '';
        } catch (error) {
            if (error.name === 'AbortError' && !timedOut) return;

            console.error('Erreur météo:', error);
            const message = timedOut
                ? 'La récupération des données météo a expiré. Réessayez.'
                : error.message || 'Vérifiez le nom de la ville ou réessayez plus tard.';
            document.getElementById('risk-badge').textContent = 'Données indisponibles';
            document.getElementById('risk-badge').className = 'risk-badge risk-high';
            document.getElementById('weather-desc').textContent = message;
            document.getElementById('weather-live-state').textContent = 'Mise à jour impossible';
            document.getElementById('weather-last-updated').textContent = message;
            citySuggestionStatus.textContent = '';
        } finally {
            window.clearTimeout(requestTimeout);
            if (weatherRequestController === controller) {
                weatherRequestController = null;
                document.getElementById('weather-refresh-button').disabled = !lastWeatherRequest;
            }
        }
    }

    const weatherSearchForm = document.getElementById('weather-search-form');
    const weatherSearchInput = document.getElementById('city-search');
    const citySuggestions = document.getElementById('city-suggestions');
    const citySuggestionStatus = document.getElementById('city-suggestion-status');
    let citySuggestionItems = [];
    let activeCitySuggestion = -1;
    let citySuggestionTimer = 0;
    let citySuggestionController = null;
    let selectedWeatherLocation = null;

    document.querySelectorAll('[data-temperature-unit]').forEach(button => {
        button.addEventListener('click', () => {
            temperatureUnit = button.dataset.temperatureUnit;
            updateTemperatureDisplays();
        });
    });

    document.getElementById('weather-refresh-button').addEventListener('click', () => {
        if (lastWeatherRequest) {
            fetchWeather(lastWeatherRequest.city, lastWeatherRequest.coordinates);
        }
    });

    document.getElementById('weather-location-button').addEventListener('click', event => {
        const button = event.currentTarget;
        if (!navigator.geolocation) {
            document.getElementById('weather-last-updated').textContent =
                'La géolocalisation n’est pas disponible dans ce navigateur.';
            return;
        }

        button.disabled = true;
        document.getElementById('weather-last-updated').textContent = 'Recherche de votre position…';
        navigator.geolocation.getCurrentPosition(
            position => {
                button.disabled = false;
                weatherSearchInput.value = 'Ma position';
                selectedWeatherLocation = {
                    lat: position.coords.latitude,
                    lon: position.coords.longitude
                };
                fetchWeather('', selectedWeatherLocation);
            },
            error => {
                button.disabled = false;
                const messages = {
                    1: 'Autorisez la géolocalisation pour afficher la météo près de vous.',
                    2: 'Votre position est momentanément indisponible.',
                    3: 'La recherche de votre position a expiré.'
                };
                document.getElementById('weather-last-updated').textContent =
                    messages[error.code] || 'Impossible de récupérer votre position.';
            },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
        );
    });

    if (weatherSearchForm && weatherSearchInput) {
        function closeCitySuggestions() {
            citySuggestions.hidden = true;
            citySuggestions.replaceChildren();
            weatherSearchInput.setAttribute('aria-expanded', 'false');
            weatherSearchInput.removeAttribute('aria-activedescendant');
            activeCitySuggestion = -1;
            citySuggestionItems = [];
        }

        function setActiveCitySuggestion(index) {
            activeCitySuggestion = index;
            const options = citySuggestions.querySelectorAll('[role="option"]');
            options.forEach((option, optionIndex) => {
                const isActive = optionIndex === index;
                option.setAttribute('aria-selected', String(isActive));
                if (isActive) {
                    weatherSearchInput.setAttribute('aria-activedescendant', option.id);
                    option.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function selectCitySuggestion(index) {
            const feature = citySuggestionItems[index];
            if (!feature) return;

            const properties = feature.properties;
            const [longitude, latitude] = feature.geometry.coordinates;
            const city = properties.city || properties.locality || properties.name || properties.district;
            if (!city) return;

            weatherSearchInput.value = city;
            selectedWeatherLocation = { lat: latitude, lon: longitude };
            closeCitySuggestions();
            citySuggestionStatus.textContent = `${city} sélectionnée. Chargement de la météo…`;
            fetchWeather(city, selectedWeatherLocation);
        }

        async function loadCitySuggestions(query) {
            const controller = new AbortController();
            citySuggestionController = controller;
            let timedOut = false;
            const timeout = window.setTimeout(() => {
                timedOut = true;
                controller.abort();
            }, 8000);

            try {
                const params = new URLSearchParams({ q: query, limit: '5', lang: 'fr' });
                const response = await fetch(`https://photon.komoot.io/api/?${params}`, {
                    headers: { Accept: 'application/geo+json' },
                    signal: controller.signal
                });
                if (!response.ok) {
                    throw new Error(`Erreur du service de localisation HTTP ${response.status}`);
                }

                const data = await response.json();
                if (controller.signal.aborted || citySuggestionController !== controller) return;

                citySuggestionItems = Array.isArray(data.features)
                    ? data.features.filter(feature => {
                        const coordinates = feature.geometry?.coordinates;
                        const properties = feature.properties || {};
                        return Array.isArray(coordinates)
                            && coordinates.length >= 2
                            && Number.isFinite(Number(coordinates[0]))
                            && Number.isFinite(Number(coordinates[1]))
                            && Boolean(properties.city || properties.locality || properties.name || properties.district);
                    })
                    : [];

                citySuggestions.replaceChildren();
                citySuggestionItems.forEach((feature, index) => {
                    const properties = feature.properties || {};
                    const city = properties.city || properties.locality || properties.name || properties.district;

                    const details = [
                        (properties.county || properties.district) && `Département : ${properties.county || properties.district}`,
                        properties.state && `Région : ${properties.state}`,
                        properties.country && `Pays : ${properties.country}`
                    ].filter(Boolean);

                    const option = document.createElement('li');
                    option.id = `city-suggestion-${index}`;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.dataset.index = String(index);

                    const name = document.createElement('span');
                    name.className = 'city-suggestion-name';
                    name.textContent = city;

                    const context = document.createElement('span');
                    context.className = 'city-suggestion-context';
                    context.textContent = details.join(' · ') || 'Localisation précisée sur la carte';

                    option.append(name, context);
                    option.addEventListener('mouseenter', () => setActiveCitySuggestion(index));
                    option.addEventListener('mousedown', event => event.preventDefault());
                    option.addEventListener('click', () => selectCitySuggestion(index));
                    citySuggestions.appendChild(option);
                });

                if (citySuggestions.childElementCount === 0) {
                    closeCitySuggestions();
                    citySuggestionStatus.textContent = 'Aucune ville trouvée. Vous pouvez lancer la recherche directement.';
                    return;
                }

                citySuggestions.hidden = false;
                weatherSearchInput.setAttribute('aria-expanded', 'true');
                citySuggestionStatus.textContent = `${citySuggestions.childElementCount} suggestions disponibles.`;
            } catch (error) {
                if (error.name === 'AbortError') {
                    if (timedOut && citySuggestionController === controller) {
                        closeCitySuggestions();
                        citySuggestionStatus.textContent = 'La recherche de villes a expiré. Vous pouvez lancer la recherche directement.';
                    }
                    return;
                }

                console.error('Erreur de recherche des villes:', error);
                closeCitySuggestions();
                citySuggestionStatus.textContent = 'Suggestions indisponibles. Vous pouvez toujours rechercher la ville.';
            } finally {
                window.clearTimeout(timeout);
                if (citySuggestionController === controller) {
                    citySuggestionController = null;
                }
            }
        }

        weatherSearchInput.addEventListener('input', () => {
            selectedWeatherLocation = null;
            window.clearTimeout(citySuggestionTimer);
            citySuggestionController?.abort();
            citySuggestionController = null;
            closeCitySuggestions();

            const query = weatherSearchInput.value.trim();
            if (query.length < 3) {
                citySuggestionStatus.textContent = query
                    ? 'Saisissez au moins trois caractères pour afficher les suggestions.'
                    : '';
                return;
            }

            citySuggestionStatus.textContent = 'Recherche des villes…';
            citySuggestionTimer = window.setTimeout(() => loadCitySuggestions(query), 450);
        });

        weatherSearchInput.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeCitySuggestions();
                citySuggestionStatus.textContent = '';
                return;
            }

            if (citySuggestions.hidden || citySuggestions.childElementCount === 0) return;

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const count = citySuggestions.childElementCount;
                const nextIndex = event.key === 'ArrowDown'
                    ? (activeCitySuggestion + 1) % count
                    : (activeCitySuggestion <= 0 ? count - 1 : activeCitySuggestion - 1);
                setActiveCitySuggestion(nextIndex);
            } else if (event.key === 'Enter' && activeCitySuggestion >= 0) {
                event.preventDefault();
                selectCitySuggestion(activeCitySuggestion);
            }
        });

        document.addEventListener('click', event => {
            if (!weatherSearchForm.contains(event.target)) {
                closeCitySuggestions();
            }
        });

        weatherSearchForm.addEventListener('submit', event => {
            event.preventDefault();
            citySuggestionController?.abort();
            citySuggestionController = null;
            window.clearTimeout(citySuggestionTimer);
            closeCitySuggestions();
            citySuggestionStatus.textContent = '';
            fetchWeather(weatherSearchInput.value.trim(), selectedWeatherLocation);
        });
    }

    window.addEventListener('resize', () => {
        window.setTimeout(() => map.invalidateSize(), 150);
    }, { passive: true });
</script>