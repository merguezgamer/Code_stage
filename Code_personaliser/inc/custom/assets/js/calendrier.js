(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    const calendar = document.getElementById("calendar");
    if (!calendar) return;

    const tooltip = document.getElementById("eventTooltip");
    if (tooltip && tooltip.parentNode !== document.body) {
        document.body.appendChild(tooltip); // Déplace le tooltip à la racine du HTML
    }
    if (tooltip) {
      tooltip.addEventListener("click", (e) => {
        e.stopPropagation();
      });
    }
    const events =
      window.calendrierData && window.calendrierData.events
        ? window.calendrierData.events
        : [];

    const monthNames = [
      "Janvier",
      "Février",
      "Mars",
      "Avril",
      "Mai",
      "Juin",
      "Juillet",
      "Août",
      "Septembre",
      "Octobre",
      "Novembre",
      "Décembre",
    ];
    const dayNames = ["Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim"];

    let currentDate = new Date();
    let selectedDateStr = null;
    let activeEventId = null;

    // Détecte si on est sur mobile/tablette (correspond au breakpoint CSS 1100px)
    function isMobile() {
      return window.innerWidth <= 1100;
    }

    function formatDate(date) {
      const y = date.getFullYear();
      const m = String(date.getMonth() + 1).padStart(2, "0");
      const d = String(date.getDate()).padStart(2, "0");
      return `${y}-${m}-${d}`;
    }

    function formatEventDate(event) {
      const startDate = new Date(event.start + "T00:00:00");
      const endDate = new Date(event.end + "T00:00:00");
      let text = `${startDate.getDate()} ${monthNames[startDate.getMonth()]}`;
      if (event.start !== event.end) {
        text += ` au ${endDate.getDate()} ${monthNames[endDate.getMonth()]}`;
      }
      return text;
    }

    function handleTooltipMove(e) {
      if (isMobile()) return; // Sur mobile, le tooltip est fixe, on ne le déplace pas

      const tooltipWidth = tooltip.offsetWidth || 280;
      const tooltipHeight = tooltip.offsetHeight || 350;

      const windowWidth = window.innerWidth;
      const windowHeight = window.innerHeight;

      // Position de base : juste à côté du curseur (coordonnées fixes de l'écran)
      let left = e.clientX + 20;
      let top = e.clientY + 20;

      // Anti-débordement à droite : si ça dépasse, on l'affiche à gauche du curseur
      if (left + tooltipWidth > windowWidth) {
        left = e.clientX - tooltipWidth - 20;
      }
      
      // Anti-débordement en bas : si ça dépasse, on le remonte au-dessus du curseur
      if (top + tooltipHeight > windowHeight) {
        top = e.clientY - tooltipHeight - 20;
      }

      // Sécurités minimales pour éviter qu'il sorte de l'écran
      if (left < 10) left = 10;
      if (top < 10) top = 10;

      tooltip.style.left = left + "px";
      tooltip.style.top = top + "px";
    }

    function showTooltip(event) {
      const tooltipLink = tooltip.querySelector(".event-tooltip-link");
      if (tooltipLink) {
        tooltipLink.href = event.link || "#";
      }

      tooltip.style.display = "block"; // 1. On le force à réapparaître dans le layout

      // Petit hack pour forcer le navigateur à appliquer le display avant l'animation
      setTimeout(() => {
        tooltip.classList.add("visible");
      }, 10);

      tooltip.querySelector(".event-tooltip-image").style.backgroundImage =
        `url(${event.image})`;
      tooltip.querySelector(".event-tooltip-title").innerHTML = event.title;
      tooltip.querySelector(".event-tooltip-date").innerHTML =
        formatEventDate(event);
      tooltip.querySelector(".event-tooltip-desc").innerHTML =
        event.description || "Aucune description disponible.";
    }

    function hideTooltip() {
      tooltip.classList.remove("visible");
      activeEventId = null;

      // 2. On attend la fin de l'animation (ex: 300ms) pour le retirer complètement du layout
      setTimeout(() => {
        if (!tooltip.classList.contains("visible")) {
          tooltip.style.display = "none";
        }
      }, 300); // Aligne ce temps (300) sur la durée de ta transition CSS si tu en as une
    }

    function highlightEvent(eventId) {
      document.querySelectorAll(`[data-id="${eventId}"]`).forEach((el) => {
        el.classList.add("highlighted");
      });
      document.querySelectorAll(".event-bar, .event-card").forEach((el) => {
        if (el.getAttribute("data-id") !== eventId) {
          el.classList.add("dimmed");
        }
      });
    }

    function removeHighlight() {
      document
        .querySelectorAll(".highlighted")
        .forEach((el) => el.classList.remove("highlighted"));
      document
        .querySelectorAll(".dimmed")
        .forEach((el) => el.classList.remove("dimmed"));
    }

    function createCalendar() {
      const calendar = document.getElementById("calendar");
      const monthTitle = document.getElementById("monthTitle");
      calendar.innerHTML = "";
      hideTooltip();
      removeHighlight();

      const year = currentDate.getFullYear();
      const month = currentDate.getMonth();

      monthTitle.innerHTML = `${monthNames[month]} ${year}`;

      dayNames.forEach((day) => {
        const div = document.createElement("div");
        div.className = "day-name";
        div.innerHTML = day;
        calendar.appendChild(div);
      });

      const firstDay = new Date(year, month, 1);
      let startDay = firstDay.getDay();
      if (startDay === 0) startDay = 7;

      const daysInMonth = new Date(year, month + 1, 0).getDate();

      for (let i = 1; i < startDay; i++) {
        const empty = document.createElement("div");
        empty.className = "day other-month";
        calendar.appendChild(empty);
      }

      const today = new Date();
      const todayStr = formatDate(today);

      const monthStart = new Date(year, month, 1);
      const monthEnd = new Date(year, month + 1, 0, 23, 59, 59);

      const visibleEvents = events
        .filter((event) => {
          const eStart = new Date(event.start + "T00:00:00");
          const eEnd = new Date(event.end + "T23:59:59");
          return eStart <= monthEnd && eEnd >= monthStart;
        })
        .sort((a, b) => {
          const dA = new Date(a.end) - new Date(a.start);
          const dB = new Date(b.end) - new Date(b.start);
          return dB - dA;
        });

      const slotMapping = Array.from({ length: daysInMonth + 1 }, () => []);

      visibleEvents.forEach((event) => {
        const s = new Date(event.start + "T00:00:00");
        const en = new Date(event.end + "T00:00:00");

        let startD = 1;
        if (s.getFullYear() === year && s.getMonth() === month)
          startD = s.getDate();

        let endD = daysInMonth;
        if (en.getFullYear() === year && en.getMonth() === month)
          endD = en.getDate();

        if (startD > endD) return;

        let slot = 0;
        while (true) {
          let free = true;
          for (let d = startD; d <= endD; d++) {
            if (slotMapping[d][slot]) {
              free = false;
              break;
            }
          }
          if (free) break;
          slot++;
        }

        for (let d = startD; d <= endD; d++) {
          slotMapping[d][slot] = event;
        }
      });

      for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = formatDate(new Date(year, month, day));

        const cell = document.createElement("div");
        cell.className = "day";
        if (dateStr === todayStr) cell.classList.add("today");
        if (dateStr === selectedDateStr) cell.classList.add("selected-day");

        const number = document.createElement("div");
        number.className = "day-number";
        number.innerHTML = day;
        cell.appendChild(number);

        const eventsContainer = document.createElement("div");
        eventsContainer.className = "day-events";

        const daySlots = slotMapping[day];
        const cleanDaySlots = daySlots.filter(Boolean);

        if (cleanDaySlots.length > 0) {
          cell.classList.add("has-events");
          const dot = document.createElement("div");
          dot.className = "day-has-events-dot";
          cell.appendChild(dot);
        }

        cell.addEventListener("click", (e) => {
          if (e.target.classList.contains("event-bar")) return;

          document
            .querySelectorAll(".selected-day")
            .forEach((el) => el.classList.remove("selected-day"));
          if (isMobile()) hideTooltip();
          removeHighlight();

          if (selectedDateStr === dateStr || cleanDaySlots.length === 0) {
            selectedDateStr = null;
            renderEventsList(month, year);
          } else {
            selectedDateStr = dateStr;
            cell.classList.add("selected-day");
            renderEventsList(month, year, dateStr);
          }
        });

        for (let i = 0; i < daySlots.length; i++) {
          const event = daySlots[i];

          if (!event) {
            const spacer = document.createElement("div");
            spacer.className = "event-spacer";
            eventsContainer.appendChild(spacer);
            continue;
          }

          const bar = document.createElement("div");
          bar.className = "event-bar";
          bar.style.backgroundColor = event.color;
          bar.setAttribute("data-id", event.id);

          if (event.isDashed) {
            bar.classList.add("event-dashed");
          }

          const isStart = dateStr === event.start;
          const isEnd = dateStr === event.end;

          if (isStart && isEnd) {
            bar.classList.add("event-single");
          } else if (isStart) {
            bar.classList.add("event-start");
          } else if (isEnd) {
            bar.classList.add("event-end");
          } else {
            bar.classList.add("event-middle");
          }

          // --- GESTION DES HOVERS (ORDINATEUR UNIQUEMENT) ---
          bar.addEventListener("mouseenter", () => {
            if (!isMobile()) {
              showTooltip(event);
              highlightEvent(event.id);
            }
          });
          bar.addEventListener("mousemove", (e) => {
            if (!isMobile()) handleTooltipMove(e);
          });
          bar.addEventListener("mouseleave", () => {
            if (!isMobile()) {
              hideTooltip();
              removeHighlight();
            }
          });

          // --- GESTION DES CLICS ---
          bar.addEventListener("click", (e) => {
            e.stopPropagation();

            if (!isMobile()) {
              // Ordinateur : le clic ouvre directement le lien
              window.open(event.link, "_blank");
            } else {
              // Mobile : 1er clic = info, 2e clic = lien
              if (activeEventId === event.id) {
                window.open(event.link, "_blank");
              } else {
                activeEventId = event.id;
                removeHighlight();
                highlightEvent(event.id);
                showTooltip(event);

                selectedDateStr = event.start;
                renderEventsList(month, year, event.start);
              }
            }
          });

          eventsContainer.appendChild(bar);
        }

        cell.appendChild(eventsContainer);
        calendar.appendChild(cell);
      }

      renderEventsList(month, year, selectedDateStr);
    }

    function renderEventsList(month, year, filterDateStr = null) {
      const list = document.getElementById("eventsList");
      const sidebarTitle = document.getElementById("sidebarTitle");
      const resetBtn = document.getElementById("resetFilterBtn");
      list.innerHTML = "";

      let filteredEvents = [];

      if (filterDateStr) {
        const targetDate = new Date(filterDateStr + "T00:00:00");
        filteredEvents = events.filter((event) => {
          const start = new Date(event.start + "T00:00:00");
          const end = new Date(event.end + "T00:00:00");
          return targetDate >= start && targetDate <= end;
        });

        const d = new Date(filterDateStr + "T00:00:00");
        sidebarTitle.innerHTML = `Le ${d.getDate()} ${monthNames[d.getMonth()]}`;
        resetBtn.style.display = "inline-block";
      } else {
        const monthStart = new Date(year, month, 1);
        const monthEnd = new Date(year, month + 1, 0, 23, 59, 59);

        filteredEvents = events.filter((event) => {
          const eStart = new Date(event.start + "T00:00:00");
          const eEnd = new Date(event.end + "T23:59:59");
          return eStart <= monthEnd && eEnd >= monthStart;
        });
        sidebarTitle.innerHTML = "Événements du mois";
        resetBtn.style.display = "none";
      }

      if (filteredEvents.length === 0) {
        list.innerHTML =
          "<p class='no-events'>Aucun événement pour cette sélection.</p>";
        return;
      }

      filteredEvents.forEach((event) => {
        const card = document.createElement("a");
        card.className = "event-card";
        card.href = event.link;
        card.target = "_blank";
        card.setAttribute("data-id", event.id);
        card.style.setProperty("--event-accent-color", event.color);

        if (event.isDashed) {
          card.classList.add("card-dashed");
        }

        const startDate = new Date(event.start + "T00:00:00");
        const endDate = new Date(event.end + "T00:00:00");

        let dateText = `${startDate.getDate()} ${monthNames[startDate.getMonth()].substring(0, 3).toLowerCase()}`;
        if (event.start !== event.end) {
          dateText += ` → ${endDate.getDate()} ${monthNames[endDate.getMonth()].substring(0, 3).toLowerCase()}`;
        }

        card.innerHTML = `
      <h3>${event.title}</h3>
      <div class="event-date">
        <span class="date-icon">📅</span>
        <span class="date-text">${dateText} </span>
      </div>
    `;

        // Hovers ordi
        card.addEventListener("mouseenter", () => {
          if (!isMobile()) {
            showTooltip(event);
            highlightEvent(event.id);
          }
        });
        card.addEventListener("mousemove", (e) => {
          if (!isMobile()) handleTooltipMove(e);
        });
        card.addEventListener("mouseleave", () => {
          if (!isMobile()) {
            hideTooltip();
            removeHighlight();
          }
        });

        // Clics
        card.addEventListener("click", (e) => {
          if (isMobile()) {
            if (activeEventId !== event.id) {
              e.preventDefault();
              activeEventId = event.id;
              removeHighlight();
              highlightEvent(event.id);
              showTooltip(event);
            }
          }
        });

        list.appendChild(card);
      });
    }

    // Sur mobile, ferme l'infobulle si on clique ailleurs
    document.addEventListener("click", (e) => {
      if (
        isMobile() &&
        !e.target.closest(".calendar-grid") &&
        !e.target.closest(".event-card") &&
        !e.target.closest(".event-tooltip")
      ) {
        hideTooltip();
        removeHighlight();
      }
    });

    document.getElementById("resetFilterBtn").addEventListener("click", () => {
      selectedDateStr = null;
      document
        .querySelectorAll(".selected-day")
        .forEach((el) => el.classList.remove("selected-day"));
      createCalendar();
    });

    document.getElementById("prevMonth").addEventListener("click", () => {
      selectedDateStr = null;
      currentDate.setMonth(currentDate.getMonth() - 1);
      createCalendar();
    });

    document.getElementById("nextMonth").addEventListener("click", () => {
      selectedDateStr = null;
      currentDate.setMonth(currentDate.getMonth() + 1);
      createCalendar();
    });

    const eventsListContainer = document.getElementById("eventsList");
    if (eventsListContainer) {
      eventsListContainer.addEventListener("scroll", () => {
        if (isMobile()) {
          hideTooltip();
          removeHighlight();
        }
      });
    }

    // Masque le tooltip si l'utilisateur fait défiler toute la page (mobile)
    window.addEventListener(
      "scroll",
      () => {
        if (isMobile()) {
          hideTooltip();
          removeHighlight();
        }
      },
      { passive: true },
    ); // Le paramètre passive améliore les performances de scroll sur mobile

    createCalendar();
  });
})();
