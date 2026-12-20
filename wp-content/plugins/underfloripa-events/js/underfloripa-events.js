document.addEventListener("DOMContentLoaded", function () {
  const citySelect = document.getElementById("uf-event-city-filter");

  if (citySelect) {
    const moreLink = citySelect
      .closest(".widget")
      ?.querySelector(".view-more-events");
    const agendaUrl = moreLink ? moreLink.href : "";

    citySelect.addEventListener("change", function () {
      const city = citySelect.value;

      // Carry the city into "Ver mais eventos" (/agenda/?cidade=slug).
      if (moreLink && agendaUrl) {
        const url = new URL(agendaUrl);
        if (city) {
          url.searchParams.set("cidade", city);
        } else {
          url.searchParams.delete("cidade");
        }
        moreLink.href = url.toString();
      }

      const data = new FormData();
      data.append("action", "uf_filter_events_by_city");
      data.append("city", city);

      fetch(ufEvents.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: data,
      })
        .then((response) => response.text())
        .then((html) => {
          const eventsList = document.querySelector(".uf-widget-events");
          if (eventsList) eventsList.innerHTML = html;
        });
    });
  }
});
