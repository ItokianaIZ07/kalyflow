/* KalyFlow — comportements d'interface (sans dépendance) */
(function () {
  "use strict";
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Sidebar mobile ---------- */
  var sidebar = $("#sidebar"), overlay = $(".sidebar-overlay");
  function closeSidebar() { if (sidebar) sidebar.classList.remove("open"); if (overlay) overlay.classList.remove("open"); }
  document.addEventListener("click", function (e) {
    if (e.target.closest("[data-sidebar-toggle]")) {
      if (sidebar) sidebar.classList.toggle("open");
      if (overlay) overlay.classList.toggle("open");
    } else if (e.target === overlay) { closeSidebar(); }
  });

  /* ---------- Menus déroulants ---------- */
  function closeDropdowns(except) {
    $$("[data-dropdown] .dropdown-menu.open").forEach(function (m) {
      if (m !== except) {
        m.classList.remove("open");
        var t = m.parentElement.querySelector("[data-dropdown-toggle]");
        if (t) t.setAttribute("aria-expanded", "false");
      }
    });
  }
  document.addEventListener("click", function (e) {
    var toggle = e.target.closest("[data-dropdown-toggle]");
    if (toggle) {
      var menu = toggle.parentElement.querySelector(".dropdown-menu");
      var open = menu.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      closeDropdowns(menu);
      return;
    }
    if (!e.target.closest(".dropdown-menu")) closeDropdowns();
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") { closeDropdowns(); closeSidebar(); } });

  /* ---------- Alertes ---------- */
  function dismiss(alert) { alert.classList.add("is-hiding"); setTimeout(function () { alert.remove(); }, 250); }
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-dismiss]");
    if (b) dismiss(b.closest(".alert"));
  });
  $$(".alert-success[data-autohide]").forEach(function (a) { setTimeout(function () { if (a.isConnected) dismiss(a); }, 6000); });

  /* ---------- Afficher / masquer le mot de passe ---------- */
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-toggle-password]");
    if (!b) return;
    var input = b.parentElement.querySelector("input");
    if (!input) return;
    var show = input.type === "password";
    input.type = show ? "text" : "password";
    b.setAttribute("aria-label", show ? "Masquer le mot de passe" : "Afficher le mot de passe");
  });

  /* ---------- Jauge de robustesse du mot de passe ---------- */
  $$("[data-password-meter]").forEach(function (input) {
    var bar = document.querySelector(input.getAttribute("data-password-meter"));
    if (!bar) return;
    input.addEventListener("input", function () {
      var v = input.value, score = 0;
      if (v.length >= 8) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
      var colors = ["#e7e4dc", "#b91c1c", "#b45309", "#1d4ed8", "#15803d"];
      bar.style.width = (v ? Math.max(score, 1) * 25 : 0) + "%";
      bar.style.background = colors[v ? Math.max(score, 1) : 0];
    });
  });

  /* ---------- Modales (dialog natif) ---------- */
  var confirmDialog = $("#confirm-dialog");
  function openDialog(d) { if (d && typeof d.showModal === "function" && !d.open) d.showModal(); }
  document.addEventListener("click", function (e) {
    var closer = e.target.closest("[data-modal-close]");
    if (closer) { var dd = closer.closest("dialog"); if (dd) dd.close(); return; }
    if (e.target.tagName === "DIALOG" && e.target.classList.contains("modal")) e.target.close();
  });

  /* ---------- Confirmation avant envoi (data-confirm) ---------- */
  var pendingForm = null, pendingSubmitter = null;
  function lockSubmit(form, button) {
    if (form.__submitting) return false;
    form.__submitting = true;
    if (button) {
      button.__originalHtml = button.innerHTML;
      button.__originalDisabled = button.disabled;
      button.textContent = button.getAttribute("data-loading-label") || "Traitement en cours…";
      button.disabled = true;
    }
    return true;
  }
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (form.__confirmed || !form.hasAttribute("data-confirm") || !confirmDialog) return;
    e.preventDefault();
    pendingForm = form; pendingSubmitter = e.submitter || null;
    $("[data-confirm-title]", confirmDialog).textContent = form.getAttribute("data-confirm-title") || "Confirmer l'action";
    $("[data-confirm-text]", confirmDialog).textContent = form.getAttribute("data-confirm");
    var ok = $("[data-confirm-ok]", confirmDialog);
    ok.textContent = form.getAttribute("data-confirm-button") || "Confirmer";
    ok.className = "btn " + (form.getAttribute("data-confirm-tone") === "danger" ? "btn-danger" : "btn-primary");
    var icon = $(".modal-icon", confirmDialog);
    icon.className = "modal-icon" + (form.getAttribute("data-confirm-tone") === "danger" ? " danger" : "");
    openDialog(confirmDialog);
  }, true);
  if (confirmDialog) {
    confirmDialog.addEventListener("click", function (e) {
      if (!e.target.closest("[data-confirm-ok]") || !pendingForm) return;
      var f = pendingForm;
      if (pendingSubmitter && pendingSubmitter.name) {
        var h = document.createElement("input");
        h.type = "hidden"; h.name = pendingSubmitter.name; h.value = pendingSubmitter.value; f.appendChild(h);
      }
      f.__confirmed = true;
      lockSubmit(f, pendingSubmitter || f.querySelector("button[type=submit], button:not([type])"));
      confirmDialog.close();
      f.submit();
    });
    confirmDialog.addEventListener("close", function () { pendingForm = null; pendingSubmitter = null; });
  }

  /* ---------- Anti-double soumission ---------- */
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.hasAttribute("data-live-filter") || form.hasAttribute("data-no-loading")) return;
    if (form.method.toLowerCase() === "post") {
      if (!lockSubmit(form, e.submitter || form.querySelector("button[type=submit], button:not([type])"))) {
        e.preventDefault();
        return;
      }
    }
    var btn = e.submitter || form.querySelector("button[type=submit], button:not([type])");
    if (btn && btn.classList) setTimeout(function () { btn.classList.add("is-loading"); }, 0);
  });
  window.addEventListener("pageshow", function () {
    $$(".btn.is-loading").forEach(function (b) { b.classList.remove("is-loading"); });
    $$("form[method=post]").forEach(function (form) {
      form.__submitting = false;
      var btn = form.querySelector("button[type=submit], button:not([type])");
      if (btn && btn.__originalHtml !== undefined) {
        btn.innerHTML = btn.__originalHtml;
        btn.disabled = btn.__originalDisabled;
        delete btn.__originalHtml;
        delete btn.__originalDisabled;
      }
    });
  });

  /* ---------- Envoi automatique d'un select ---------- */
  document.addEventListener("change", function (e) {
    var el = e.target.closest("[data-autosubmit]");
    if (el && el.form) el.form.requestSubmit();
  });

  /* ---------- Filtres « live » (carte, commandes, clients, audit…) ---------- */
  $$("form[data-live-filter]").forEach(function (form) {
    var target = document.querySelector(form.getAttribute("data-live-filter"));
    if (!target) return;
    var timer = null, controller = null;
    function urlFrom(page) {
      var url = new URL(form.getAttribute("action") || location.pathname, location.origin);
      new FormData(form).forEach(function (v, k) { if (v !== "" && k !== "page") url.searchParams.set(k, v); });
      if (page && page > 1) url.searchParams.set("page", page);
      return url;
    }
    function load(url) {
      if (controller) controller.abort();
      controller = new AbortController();
      target.classList.add("is-loading-results");
      fetch(url.toString(), { headers: { "X-Requested-With": "XMLHttpRequest" }, signal: controller.signal })
        .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, "text/html");
          var next = doc.querySelector(form.getAttribute("data-live-filter"));
          if (next) target.innerHTML = next.innerHTML;
          history.replaceState({}, "", url);
        })
        .catch(function (err) { if (err && err.name === "AbortError") return; })
        .then(function () { target.classList.remove("is-loading-results"); });
    }
    form.addEventListener("submit", function (e) { e.preventDefault(); clearTimeout(timer); load(urlFrom(1)); });
    form.addEventListener("input", function (e) {
      if (e.target.type === "search" || e.target.type === "text") { clearTimeout(timer); timer = setTimeout(function () { load(urlFrom(1)); }, 300); }
    });
    form.addEventListener("change", function (e) { if (e.target.tagName === "SELECT" || e.target.type === "date" || e.target.type === "checkbox") { clearTimeout(timer); load(urlFrom(1)); } });
    var reset = form.querySelector("[data-reset]");
    if (reset) reset.addEventListener("click", function (e) {
      e.preventDefault();
      $$("input[type=search], input[type=text], input[type=date]", form).forEach(function (i) { i.value = ""; });
      $$("select", form).forEach(function (s) { s.selectedIndex = 0; });
      load(urlFrom(1));
    });
    target.addEventListener("click", function (e) {
      var a = e.target.closest(".pagination a");
      if (!a) return;
      e.preventDefault();
      load(new URL(a.href));
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  });

  /* ---------- Lignes dynamiques de commande (OrderLine) ---------- */
  var orderList = $("#order-lines-list"), addLineBtn = $("#add-order-line"), productTpl = $("#product-options-tpl");
  if (orderList && addLineBtn && productTpl) {
    var lineIndex = $$(".order-line-row", orderList).length;
    var recapQty = $("#order-recap-qty"), recapTotal = $("#order-recap-total");

    function getRows() { return $$(".order-line-row", orderList); }

    function refreshOrderRecap() {
      var totalQty = 0, totalAmount = 0;
      var rows = getRows();
      rows.forEach(function (row) {
        var sel = row.querySelector("select");
        var qtyInput = row.querySelector('input[type="number"]');
        var opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
        var price = opt && opt.value ? parseFloat(opt.getAttribute("data-price") || "0") : 0;
        var qty = Math.max(0, parseInt(qtyInput ? qtyInput.value : "0", 10) || 0);
        if (opt && opt.value) {
          totalQty += qty;
          totalAmount += price * qty;
        }
        var rm = row.querySelector(".remove-line");
        if (rm) rm.disabled = rows.length === 1;
      });
      if (recapQty) recapQty.textContent = String(totalQty);
      if (recapTotal) recapTotal.textContent = totalAmount.toLocaleString("fr-FR") + " Ar";
    }

    function buildOrderRow() {
      var row = document.createElement("div");
      row.className = "order-line-row";
      row.innerHTML =
        '<select name="lines[' + lineIndex + '][product_id]" required aria-label="Plat"><option value="">Choisir un plat</option>' + productTpl.innerHTML + '</select>' +
        '<input type="number" name="lines[' + lineIndex + '][quantity]" min="1" max="99" value="1" required aria-label="Quantité">' +
        '<input type="text" name="lines[' + lineIndex + '][prep_note]" maxlength="160" placeholder="Note (sans piment…)" aria-label="Note de préparation">' +
        '<button type="button" class="remove-line" title="Retirer" aria-label="Retirer cette ligne"><svg class="icon icon-sm" aria-hidden="true"><use href="#i-x"></use></svg></button>';
      lineIndex++;
      return row;
    }

    addLineBtn.addEventListener("click", function () {
      var row = buildOrderRow();
      orderList.appendChild(row);
      refreshOrderRecap();
      var s = row.querySelector("select");
      if (s) s.focus();
    });

    orderList.addEventListener("click", function (e) {
      var rm = e.target.closest(".remove-line");
      if (!rm || getRows().length <= 1) return;
      rm.closest(".order-line-row").remove();
      refreshOrderRecap();
    });

    orderList.addEventListener("change", refreshOrderRecap);
    orderList.addEventListener("input", refreshOrderRecap);
    refreshOrderRecap();
  }

  /* ---------- Connexion hors ligne ---------- */
  var connectionBanner = $("#connection-banner");
  var connectionMessage = $("#connection-message");
  var retryConnection = $("#retry-connection");
  var offlineForm = null;

  function showConnectionState() {
    if (!connectionBanner) return;
    var offline = navigator.onLine === false;
    connectionBanner.hidden = !offline;
    if (offline && connectionMessage) {
      connectionMessage.textContent = "Connexion interrompue. Vos données saisies restent conservées dans le formulaire.";
    }
  }

  window.addEventListener("offline", showConnectionState);
  window.addEventListener("online", function () {
    if (connectionMessage) connectionMessage.textContent = "Connexion rétablie.";
    if (connectionBanner) {
      setTimeout(function () { connectionBanner.hidden = true; }, 1200);
    }
  });

  document.addEventListener("submit", function (e) {
    if (navigator.onLine === false && e.target.method.toLowerCase() === "post") {
      e.preventDefault();
      offlineForm = e.target;
      showConnectionState();
      if (retryConnection) retryConnection.focus();
    }
  }, true);

  if (retryConnection) {
    retryConnection.addEventListener("click", function () {
      if (!navigator.onLine) {
        showConnectionState();
        if (connectionMessage) connectionMessage.textContent = "Toujours hors ligne. Vérifiez votre réseau puis réessayez.";
        return;
      }
      if (offlineForm) offlineForm.requestSubmit();
    });
  }
  showConnectionState();
})();
