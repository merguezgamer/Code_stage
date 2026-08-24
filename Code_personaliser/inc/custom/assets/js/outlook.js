/**
 * Outlook Calendar - JS réactif avec Autocomplétion & Feedback Visuel Avancé
 * Version: 5.6.0 (Tooltip Toggle au Re-clic)
 */
(function ($) {
  // Fonction globale pour fermer proprement le tooltip et nettoyer les états actifs
  function closeTooltip() {
    $("#obc-tooltip").removeClass("is-active is-mobile-active");
    $(".fc-event").removeClass("obc-event-active"); // Retire le feedback visuel
  }

  $(document).on("click", function (e) {
    if (
      !$(e.target).closest(".fc-event").length &&
      !$(e.target).closest("#obc-tooltip").length
    ) {
      closeTooltip();
    }
  });

  function initWhenReady() {
    if (
      typeof window.OutlookCalendarData !== "undefined" &&
      Object.keys(window.OutlookCalendarData).length > 0
    ) {
      initAllCalendars();
    } else {
      setTimeout(initWhenReady, 100);
    }
  }

  $(document).ready(initWhenReady);

  function initAllCalendars() {
    for (const uniqueId in window.OutlookCalendarData) {
      const config = window.OutlookCalendarData[uniqueId];
      initCalendar(config.calendarId, config.uniqueId, config.ajaxUrl);
    }
  }

  function initCalendar(calendarId, uniqueId, ajaxUrl) {
    const calendarEl = document.getElementById(uniqueId);
    if (!calendarEl) return;

    let calendar = null;

    // Éléments du DOM du Modal
    const overlay = $("#obc-modal-" + uniqueId);
    const closeBtn = $("#obc-close-" + uniqueId);
    const submitBtn = $("#obc-submit-" + uniqueId);
    const spinner = $("#obc-spinner-" + uniqueId);
    const btnText = $("#obc-btn-text-" + uniqueId);
    const errorBox = $("#obc-error-" + uniqueId);
    const globalErrorBox = $("#obc-global-error-" + uniqueId);

    const inputName = $("#obc-input-name-" + uniqueId);
    const inputReason = $("#obc-input-reason-" + uniqueId);
    const inputDestination = $("#obc-input-destination-" + uniqueId);
    const timeRender = $("#obc-time-render-" + uniqueId);

    const splitStartDate = $("#res-start-date-" + uniqueId);
    const splitStartHour = $("#res-start-hour-" + uniqueId);
    const splitEndDate = $("#res-end-date-" + uniqueId);
    const splitEndHour = $("#res-end-hour-" + uniqueId);

    let selectedStartDate = null;
    let selectedEndDate = null;

    function buildHourDropdowns() {
      splitStartHour.empty();
      splitEndHour.empty();
      for (let h = 6; h <= 23; h++) {
        const hourStr = h.toString().padStart(2, "0") + ":00";
        splitStartHour.append(new Option(hourStr, hourStr));
        splitEndHour.append(new Option(hourStr, hourStr));
      }
    }
    buildHourDropdowns();

if ($("#obc-tooltip").length === 0) {
  $("body").append(
    '<div id="obc-tooltip" class="obc-event-tooltip"><div class="obc-tooltip-content"></div></div>',
  );
}

    inputDestination.attr("autocomplete", "off");
    const suggestionsContainer = $('<div class="obc-autocomplete-suggestions"></div>');
    inputDestination.after(suggestionsContainer);

    let searchTimeout = null;
    inputDestination.on("input", function () {
      const query = $(this).val().trim();
      clearTimeout(searchTimeout);
      suggestionsContainer.empty().hide();

      if (query.length < 3) return;

      searchTimeout = setTimeout(function () {
        $.ajax({
          url: `https://api-adresse.data.gouv.fr/search/?q=${encodeURIComponent(query)}&type=municipality&limit=5`,
          method: "GET",
          success: function (data) {
            if (data.features && data.features.length > 0) {
              suggestionsContainer.empty();
              const suggestionsAffichees = new Set();

              data.features.forEach(function (feature) {
                const city = feature.properties.name;
                const postcode = feature.properties.postcode ? ` (${feature.properties.postcode})` : "";
                const texteSuggestion = `${city}${postcode}`;

                if (suggestionsAffichees.has(texteSuggestion)) return;
                suggestionsAffichees.add(texteSuggestion);

                const item = $('<div class="obc-suggestion-item"></div>')
                  .text(texteSuggestion)
                  .on("click", function () {
                    inputDestination.val(texteSuggestion);
                    suggestionsContainer.empty().hide();
                  });

                suggestionsContainer.append(item);
              });
              suggestionsContainer.show();
            }
          }
        });
      }, 300);
    });

    function syncInputsFromSplit() {
      const dateStartVal = splitStartDate.val();
      const hourStartVal = splitStartHour.val();
      const dateEndVal = splitEndDate.val();
      const hourEndVal = splitEndHour.val();

      if (!dateStartVal || !hourStartVal || !dateEndVal || !hourEndVal) return;

      const finalStart = new Date(dateStartVal + "T" + hourStartVal + ":00");
      const finalEnd = new Date(dateEndVal + "T" + hourEndVal + ":00");

      if (isNaN(finalStart.getTime()) || isNaN(finalEnd.getTime())) return;

      selectedStartDate = finalStart;
      selectedEndDate = finalEnd;

      const isoStart = dateStartVal + "T" + hourStartVal + ":00";
      const isoEnd = dateEndVal + "T" + hourEndVal + ":00";
      $("#res-start-" + uniqueId).val(isoStart);
      $("#res-end-" + uniqueId).val(isoEnd);

      const optionsDate = { weekday: "long", day: "numeric", month: "long" };
      timeRender.html(
        `<strong>Du :</strong> ${finalStart.toLocaleDateString("fr-FR", optionsDate)} à ${hourStartVal}<br>` +
        `<strong>Au :</strong> ${finalEnd.toLocaleDateString("fr-FR", optionsDate)} à ${hourEndVal}`,
      );

      const now = new Date();
      errorBox.hide().text("");
      submitBtn.prop("disabled", false);

      if (finalStart < now) {
        showError("Impossible de réserver dans le passé.");
        return;
      }
      if (finalStart >= finalEnd) {
        showError("L'heure de fin doit être après l'heure de début.");
        return;
      }
      if (checkOverlapStrict(finalStart, finalEnd)) {
        showError("⚠️ Ce créneau horaire chevauche une réservation existante !");
        return;
      }
    }

    splitStartDate.on("change", syncInputsFromSplit);
    splitStartHour.on("change", syncInputsFromSplit);
    splitEndDate.on("change", syncInputsFromSplit);
    splitEndHour.on("change", syncInputsFromSplit);

    function showError(message) {
      errorBox.text(message).fadeIn();
      submitBtn.prop("disabled", true);
    }

    function checkOverlapStrict(startDt, endDt) {
      if (!calendar) return false; 
      let hasOverlap = false;
      calendar.getEvents().forEach(function (ev) {
        const evEnd = ev.end || ev.start;
        if (startDt < evEnd && endDt > ev.start) {
          hasOverlap = true;
        }
      });
      return hasOverlap;
    }

    const isMobile = window.innerWidth < 1000;

    calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: isMobile ? "timeGridDay" : "timeGridWeek",
      height: "auto",
      locale: "fr",
      firstDay: 1,
      slotMinTime: "06:00:00",
      slotMaxTime: "23:00:00",
      allDaySlot: false,
      slotDuration: "01:00:00",
      snapDuration: "01:00:00",
      selectable: true,
      selectMirror: true,
      buttonText: {
    today:    "Aujourd'hui",
    month:    "Mois",
    week:     "Semaine",
    day:      "Jour",
    list:     "Liste"
  },
      headerToolbar: {
        left: "prev,next today",
        center: "title",
        right: "dayGridMonth,timeGridWeek,timeGridDay",
      },

      events: function (info, successCallback, failureCallback) {
        $.ajax({
          url: ajaxUrl,
          type: "GET",
          dataType: "json",
          data: {
            action: "get_outlook_events",
            calendar_id: calendarId,
            start: info.start.toISOString(),
            end: info.end.toISOString(),
          },
          success: function (res) {
            if (res && res.error) {
              globalErrorBox.text("⚠️ Erreur : " + res.message).show();
              successCallback([]);
            } else {
              globalErrorBox.hide();
              successCallback(res);
            }
          },
          error: function () {
            globalErrorBox.text("⚠️ Erreur réseau serveur.").show();
            successCallback([]);
          },
        });
      },

      // 🌟 GESTION DU CLIC ET DU DOUBLE-CLIC (TOGGLE CLOSING)
      eventClick: function (info) {
        info.jsEvent.preventDefault();
        info.jsEvent.stopPropagation();

        // 🆕 SÉCURITÉ RE-CLIC : Si l'élément cliqué est déjà actif, on ferme tout et on s'arrête là
        if ($(info.el).hasClass("obc-event-active")) {
          closeTooltip();
          return;
        }

        // Sinon, on nettoie les anciens événements et on active celui-ci
        $(".fc-event").removeClass("obc-event-active");
        $(info.el).addClass("obc-event-active");

        const tooltip = $("#obc-tooltip");
        const content = tooltip.find(".obc-tooltip-content");

        const statusTitle = info.event.title;
        const detailsText = (info.event.extendedProps && info.event.extendedProps.fullSubject) || "Aucun détail disponible";
        
        const timeOpts = { hour: "2-digit", minute: "2-digit" };
        const startStr = info.event.start.toLocaleTimeString("fr-FR", timeOpts);
        const endStr = info.event.end ? info.event.end.toLocaleTimeString("fr-FR", timeOpts) : "";

        let tooltipHTML = `
          <div style="font-weight: 700; color: #0f172a; margin-bottom: 4px; font-size: 0.95rem;">${statusTitle}</div>
          <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">🕒 Horaires : ${startStr} - ${endStr}</div>
          <div style="border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 0.85rem; color: #1e293b; line-height: 1.4; font-weight: 500;">
          </div>
        `;

        content.html(tooltipHTML);

        if (window.innerWidth < 768) {
          tooltip.css({ top: "", left: "" });
          tooltip.removeClass("is-active").addClass("is-mobile-active");
        } else {
          tooltip.removeClass("is-mobile-active").addClass("is-active");

          const tooltipWidth = tooltip.outerWidth() || 280;
          const tooltipHeight = tooltip.outerHeight() || 160;
          
          let leftPos = info.jsEvent.pageX + 12;
          let topPos = info.jsEvent.pageY + 12;

          if (leftPos + tooltipWidth > window.innerWidth) {
            leftPos = info.jsEvent.pageX - tooltipWidth - 12;
          }
          if (topPos + tooltipHeight > window.innerHeight + $(window).scrollTop()) {
            topPos = info.jsEvent.pageY - tooltipHeight - 12;
          }

          tooltip.css({
            top: topPos + "px",
            left: leftPos + "px",
          });
        }
      },

      select: function (info) {
        closeTooltip(); 

        const pad = (n) => n.toString().padStart(2, "0");

        const startDay =
          info.start.getFullYear() +
          "-" +
          pad(info.start.getMonth() + 1) +
          "-" +
          pad(info.start.getDate());
        const endDay =
          info.end.getFullYear() +
          "-" +
          pad(info.end.getMonth() + 1) +
          "-" +
          pad(info.end.getDate());

        let startHours = info.start.getHours();
        let endHours = info.end.getHours();
        
        if (startHours < 6 || startHours > 23) startHours = 6;
        if (endHours < 6 || endHours > 23) endHours = 7;

        const startHour = pad(startHours) + ":00";
        const endHour = pad(endHours) + ":00";

        splitStartDate.val(startDay);
        splitStartHour.val(startHour);
        splitEndDate.val(endDay);
        splitEndHour.val(endHour);

        syncInputsFromSplit();

        inputName.val("");
        inputReason.val("");
        inputDestination.val("");
        overlay.addClass("is-active");
      },
    });

    calendar.render();

    closeBtn.on("click", function () {
      overlay.removeClass("is-active");
      calendar.unselect();
    });

    submitBtn.on("click", function () {
      const name = inputName.val().trim();
      const reason = inputReason.val().trim();
      const destination = inputDestination.val().trim();

      if (!name || !reason || !destination) {
        errorBox
          .text("Veuillez remplir le conducteur, le motif et la destination.")
          .show();
        return;
      }

      if (checkOverlapStrict(selectedStartDate, selectedEndDate)) {
        errorBox.text("Ce créneau est indisponible.").show();
        return;
      }

      submitBtn.prop("disabled", true);
      spinner.show();
      btnText.text("Envoi...");

      $.ajax({
        url: ajaxUrl,
        type: "POST",
        data: {
          action: "add_outlook_event",
          calendar_id: calendarId,
          user_name: name,
          reason: reason,
          destination: destination,
          start: $("#res-start-" + uniqueId).val(),
          end: $("#res-end-" + uniqueId).val(),
        },
        success: function (response) {
          if (response.success) {
            overlay.removeClass("is-active");
            calendar.unselect();
            calendar.refetchEvents();
          } else {
            errorBox.text(response.data.message).show();
            submitBtn.prop("disabled", false);
          }
        },
        error: function () {
          errorBox.text("Erreur système.").show();
          submitBtn.prop("disabled", false);
        },
        complete: function () {
          spinner.hide();
          btnText.text("Confirmer");
        },
      });
    });
  }
})(jQuery);