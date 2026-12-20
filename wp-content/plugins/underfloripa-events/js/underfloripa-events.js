/**
 * Sidebar widget: city filter, remembered city and "Perto de mim".
 *
 * Pages are cached, so everything personal happens here in the browser:
 * - the last city a visitor picked is kept in localStorage and picked again on
 *   their next visit (only the city slug, nothing else);
 * - "Perto de mim" asks the browser for the visitor's position only when the
 *   button is pressed, compares it with the cities' coordinates (data-lat and
 *   data-lng on the options) right here, and keeps only the chosen city. The
 *   position itself is never stored or sent anywhere.
 */
document.addEventListener("DOMContentLoaded", function () {
  const citySelect = document.getElementById("uf-event-city-filter");
  if (!citySelect) return;

  const STORAGE_KEY = "ufEventsCity";
  // Farther than this from every city with shows counts as "nowhere near".
  const MAX_DISTANCE_KM = 150;

  const widget = citySelect.closest(".widget") || document;
  const moreLink = widget.querySelector(".view-more-events");
  const agendaUrl = moreLink ? moreLink.href : "";
  const nearMeButton = widget.querySelector(".uf-event-near-me");
  const status = widget.querySelector(".uf-event-near-me-status");
  const eventsList = widget.querySelector(".uf-widget-events");

  let shownCity = citySelect.value;
  let requestId = 0;

  // localStorage can be missing or blocked (private windows, strict settings).
  function readSavedCity() {
    try {
      return window.localStorage.getItem(STORAGE_KEY) || "";
    } catch (e) {
      return "";
    }
  }

  function saveCity(city) {
    try {
      if (city) {
        window.localStorage.setItem(STORAGE_KEY, city);
      } else {
        window.localStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {
      // Not remembered; the filter still works.
    }
  }

  function setStatus(text) {
    if (status) status.textContent = text;
  }

  function hasCity(city) {
    return Array.prototype.some.call(citySelect.options, function (option) {
      return option.value === city;
    });
  }

  function cityName(city) {
    const option = Array.prototype.find.call(citySelect.options, function (o) {
      return o.value === city;
    });
    return option ? option.textContent : "";
  }

  // Carry the city into "Ver mais eventos" (/agenda/?cidade=slug).
  function updateMoreLink(city) {
    if (!moreLink || !agendaUrl) return;
    const url = new URL(agendaUrl);
    if (city) {
      url.searchParams.set("cidade", city);
    } else {
      url.searchParams.delete("cidade");
    }
    moreLink.href = url.toString();
  }

  /**
   * Show a city's events. Resolves true once the list shows them, false if the
   * request failed (for example a cached page with an expired nonce), in which
   * case the dropdown goes back to the city the list still shows.
   */
  function showCity(city) {
    citySelect.value = city;
    updateMoreLink(city);

    const thisRequest = ++requestId;
    const data = new FormData();
    data.append("action", "uf_filter_events_by_city");
    data.append("city", city);
    data.append("nonce", ufEvents.nonce);

    return fetch(ufEvents.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: data,
    })
      .then(function (response) {
        if (!response.ok) throw new Error(response.status);
        return response.text();
      })
      .then(function (html) {
        // A later pick wins over a slower earlier one.
        if (thisRequest !== requestId) return false;
        if (eventsList) eventsList.innerHTML = html;
        shownCity = city;
        return true;
      })
      .catch(function () {
        if (thisRequest !== requestId) return false;
        citySelect.value = shownCity;
        updateMoreLink(shownCity);
        return false;
      });
  }

  citySelect.addEventListener("change", function () {
    const city = citySelect.value;
    setStatus("");
    saveCity(city);
    showCity(city);
  });

  // Pick the visitor's last city again, if it still has shows.
  const savedCity = readSavedCity();
  if (savedCity && savedCity !== citySelect.value && hasCity(savedCity)) {
    showCity(savedCity);
  }

  // Great-circle distance in kilometres.
  function distanceKm(lat1, lng1, lat2, lng2) {
    const rad = Math.PI / 180;
    const dLat = (lat2 - lat1) * rad;
    const dLng = (lng2 - lng1) * rad;
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1 * rad) *
        Math.cos(lat2 * rad) *
        Math.sin(dLng / 2) *
        Math.sin(dLng / 2);
    return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  // The nearest city in the dropdown (so one with shows), or "" if none is close.
  function nearestCity(lat, lng) {
    let best = "";
    let bestDistance = MAX_DISTANCE_KM;
    Array.prototype.forEach.call(citySelect.options, function (option) {
      const cityLat = parseFloat(option.dataset.lat);
      const cityLng = parseFloat(option.dataset.lng);
      if (!option.value || isNaN(cityLat) || isNaN(cityLng)) return;
      const distance = distanceKm(lat, lng, cityLat, cityLng);
      if (distance <= bestDistance) {
        best = option.value;
        bestDistance = distance;
      }
    });
    return best;
  }

  // Geolocation only works on HTTPS pages in browsers that have it.
  if (nearMeButton && "geolocation" in navigator && window.isSecureContext) {
    nearMeButton.hidden = false;

    nearMeButton.addEventListener("click", function () {
      nearMeButton.disabled = true;
      setStatus("Procurando sua localização…");

      navigator.geolocation.getCurrentPosition(
        function (position) {
          const city = nearestCity(
            position.coords.latitude,
            position.coords.longitude
          );

          saveCity(city);
          showCity(city).then(function (shown) {
            nearMeButton.disabled = false;
            if (!shown) {
              setStatus("Não foi possível atualizar a lista. Tente de novo.");
            } else if (city) {
              setStatus("Mostrando shows em " + cityName(city) + ".");
            } else {
              setStatus(
                "Nenhum show perto de você por enquanto. Mostrando todas as cidades."
              );
            }
          });
        },
        function (error) {
          nearMeButton.disabled = false;
          setStatus(
            error.code === error.PERMISSION_DENIED
              ? "Sem acesso à sua localização. Escolha a cidade na lista."
              : "Não foi possível encontrar sua localização. Escolha a cidade na lista."
          );
        },
        // City-level accuracy is enough; a recent position is fine.
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 }
      );
    });
  }
});
