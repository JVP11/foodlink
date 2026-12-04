(() => {
  const cfg = window.FoodLinkDirectory;
  const mapEl = document.getElementById("directory-map");
  if (!cfg || !mapEl || typeof L === "undefined") return;

  const map = L.map(mapEl, {
    scrollWheelZoom: false,
    zoomControl: true,
  }).setView(cfg.center, cfg.zoom);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  // Soft area ring so the service town is obvious.
  L.circle(cfg.center, {
    radius: 4500,
    color: "#123C2D",
    weight: 2,
    fillColor: "#C5F36A",
    fillOpacity: 0.08,
  }).addTo(map);

  L.marker(cfg.center)
    .addTo(map)
    .bindPopup("<strong>Kothamangalam</strong><br>FoodLink starting service area");

  const colors = {
    hotel: "#123C2D",
    caterer: "#B54708",
    supermarket: "#175CD3",
  };

  const markers = {};
  const group = [];

  cfg.items.forEach((item) => {
    const color = colors[item.category] || "#123C2D";
    const icon = L.divIcon({
      className: "",
      html: `<div class="marker-pin" style="background:${color}"><span></span></div>`,
      iconSize: [28, 28],
      iconAnchor: [14, 28],
      popupAnchor: [0, -24],
    });

    const marker = L.marker([item.lat, item.lng], { icon }).addTo(map);
    marker.bindPopup(
      `<strong>${escapeHtml(item.name)}</strong><br>${escapeHtml(item.address)}<br><em>${escapeHtml(item.locality)}</em>`
    );
    marker.on("click", () => highlightRow(item.id, false));
    markers[item.id] = marker;
    group.push(marker);
  });

  if (group.length > 1) {
    const layer = L.featureGroup(group);
    map.fitBounds(layer.getBounds().pad(0.18));
  }

  function highlightRow(id, pan = true) {
    document.querySelectorAll(".biz-row.is-active").forEach((el) => el.classList.remove("is-active"));
    const row = document.getElementById(`biz-${id}`);
    if (row) {
      row.classList.add("is-active");
      row.scrollIntoView({ behavior: "smooth", block: "nearest" });
    }
    const marker = markers[id];
    if (marker) {
      if (pan) {
        map.panTo(marker.getLatLng(), { animate: true });
      }
      marker.openPopup();
    }
  }

  document.querySelectorAll(".biz-row").forEach((row) => {
    const activate = () => highlightRow(row.dataset.id, true);
    row.addEventListener("click", activate);
    row.addEventListener("keydown", (event) => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        activate();
      }
    });
  });

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  // Help mobile layout after sticky/flex paint.
  setTimeout(() => map.invalidateSize(), 200);
})();
