/* ============================================================
   PETBOT — FormKit: shared form enhancement helpers
   Live validation · field icons · input masks ·
   password strength + visibility toggle · confetti success
   Used by signup.js, checkout.js and contact.js.
   Load this file BEFORE the page-specific form script.
   ============================================================ */
(function () {
  "use strict";
  if (window.FormKit) return;

  var ICON_OK = "bi-check-circle-fill";
  var ICON_ERR = "bi-exclamation-circle-fill";
  var CONFETTI_COLORS = ["#2EA05F", "#198754", "#ffd166", "#ff7b54", "#7ee8fa"];

  /* ---------- field helpers ---------- */

  function fieldOf(input) {
    if (!input || !input.closest) return null;
    return input.closest(".float-field");
  }

  function iconOf(field) { return field ? field.querySelector(".field-icon") : null; }
  function msgOf(field) { return field ? field.querySelector(".field-msg") : null; }

  function clearState(input) {
    var field = fieldOf(input);
    if (!field) return;
    field.classList.remove("invalid", "valid", "shake");
    field.removeAttribute("aria-invalid");
    var msg = msgOf(field);
    if (msg) msg.remove();
    var icon = iconOf(field);
    if (icon) icon.remove();
  }

  function ensureIcon(field, input, kind) {
    var icon = iconOf(field);
    var cls = "bi field-icon " + (kind === "ok" ? ICON_OK + " field-ok" : ICON_ERR + " field-err");
    if (icon) {
      icon.className = cls;
      return icon;
    }
    icon = document.createElement("i");
    icon.setAttribute("aria-hidden", "true");
    icon.className = cls;
    if (input && input.nextSibling) {
      field.insertBefore(icon, input.nextSibling);
    } else {
      field.appendChild(icon);
    }
    return icon;
  }

  function markInvalid(input, message) {
    var field = fieldOf(input);
    if (!field) field = input.parentElement;
    if (!field) return;
    field.classList.remove("valid");
    field.classList.add("invalid");
    field.setAttribute("aria-invalid", "true");

    var msg = msgOf(field);
    if (!msg) {
      msg = document.createElement("small");
      msg.className = "field-msg";
      field.appendChild(msg);
    }
    msg.textContent = message;

    ensureIcon(field, input, "err");

    // restart the shake animation
    field.classList.remove("shake");
    void field.offsetWidth;
    field.classList.add("shake");
  }

  function markValid(input) {
    var field = fieldOf(input);
    if (!field) return;
    field.classList.remove("invalid", "shake");
    field.classList.add("valid");
    field.setAttribute("aria-invalid", "false");
    var msg = msgOf(field);
    if (msg) msg.remove();
    ensureIcon(field, input, "ok");
  }

  /* run a rule and apply the right state: rule(value, form) -> message or "" */
  function validate(input, rule) {
    var msg = rule ? rule(input.value, input.form) : "";
    if (msg) markInvalid(input, msg);
    else markValid(input);
    return msg;
  }

  /* live validation: on blur, and while typing once the field has been touched */
  function wireLive(input, rule) {
    if (!input || input.getAttribute("data-live") === "1") return;
    input.setAttribute("data-live", "1");
    var touched = false;
    input.addEventListener("blur", function () {
      touched = true;
      validate(input, rule);
    });
    input.addEventListener("input", function () {
      if (touched) validate(input, rule);
      else clearState(input);
    });
  }

  /* ---------- password show/hide toggle ---------- */

  function showPasswordToggle(input) {
    if (!input || input.type !== "password" || input.getAttribute("data-pwtoggle") === "1") return;
    var field = fieldOf(input);
    if (!field) return;
    input.setAttribute("data-pwtoggle", "1");
    field.classList.add("has-toggle");

    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "pw-toggle";
    btn.setAttribute("aria-label", "Show password");
    btn.setAttribute("aria-pressed", "false");
    btn.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
    field.appendChild(btn);

    btn.addEventListener("click", function () {
      var show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.setAttribute("aria-pressed", show ? "true" : "false");
      btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
      btn.innerHTML = '<i class="bi ' + (show ? "bi-eye-slash" : "bi-eye") + '" aria-hidden="true"></i>';
      input.focus();
    });
  }

  /* ---------- password strength meter ---------- */

  function strengthMeter(input, scoreFn) {
    if (!input || input.getAttribute("data-pwmeter") === "1") return;
    var field = fieldOf(input);
    if (!field) return;
    input.setAttribute("data-pwmeter", "1");

    var wrap = document.createElement("div");
    wrap.className = "pw-meter";
    wrap.innerHTML = '<span class="pw-bar"></span>';
    field.appendChild(wrap);
    var hint = document.createElement("span");
    hint.className = "pw-hint";
    field.appendChild(hint);

    function update() {
      var s = scoreFn ? scoreFn(input.value) : 0;
      var bar = wrap.querySelector(".pw-bar");
      var label, cls;
      if (s <= 1) { label = "Too weak"; cls = "pw-weak"; }
      else if (s === 2) { label = "Weak"; cls = "pw-weak"; }
      else if (s === 3) { label = "Fair"; cls = "pw-fair"; }
      else if (s === 4) { label = "Good"; cls = "pw-good"; }
      else { label = "Strong"; cls = "pw-strong"; }
      bar.style.width = (s * 20) + "%";
      wrap.className = "pw-meter " + cls;
      hint.textContent = input.value ? label : "";
    }
    input.addEventListener("input", update);
    update();
  }

  /* ---------- input masks ---------- */

  function digitsOnly(v) { return v.replace(/[^0-9]/g, ""); }

  /* "1234 5678 9012 3456" */
  function maskCardNumber(input) {
    if (!input || input.getAttribute("data-mask") === "card") return;
    input.setAttribute("data-mask", "card");
    input.addEventListener("input", function () {
      var d = digitsOnly(input.value).slice(0, 16);
      var parts = d.match(/.{1,4}/g) || [];
      input.value = parts.join(" ");
    });
  }

  /* digits only, capped length */
  function maskDigits(input, maxLen) {
    if (!input || input.getAttribute("data-mask") === "digits") return;
    input.setAttribute("data-mask", "digits");
    input.addEventListener("input", function () {
      input.value = digitsOnly(input.value).slice(0, maxLen);
    });
  }

  /* month: allow "12" or a month name like "jan", capped at 3 chars */
  function maskMonth(input) {
    if (!input || input.getAttribute("data-mask") === "month") return;
    input.setAttribute("data-mask", "month");
    input.addEventListener("input", function () {
      input.value = input.value.replace(/[^0-9A-Za-z]/g, "").slice(0, 3);
    });
  }

  /* Luhn checksum for a 16-digit card number */
  function luhn(numStr) {
    var d = digitsOnly(numStr);
    if (d.length !== 16) return false;
    if (/^0+$/.test(d)) return false; // all zeros slips through the checksum
    var sum = 0;
    var alt = false;
    for (var i = d.length - 1; i >= 0; i--) {
      var n = parseInt(d.charAt(i), 10);
      if (alt) { n *= 2; if (n > 9) n -= 9; }
      sum += n;
      alt = !alt;
    }
    return sum % 10 === 0;
  }

  /* ---------- confetti burst (no library) ---------- */

  function confetti(container) {
    var el = container || document.body;
    var overlay = document.createElement("div");
    overlay.className = "confetti-burst";
    el.appendChild(overlay);
    var rect = el.getBoundingClientRect();
    overlay.style.left = (rect.left + rect.width / 2) + "px";
    overlay.style.top = (rect.top + Math.min(rect.height, 120) / 2) + "px";

    for (var i = 0; i < 36; i++) {
      var p = document.createElement("i");
      p.className = "confetti-piece";
      var angle = Math.random() * Math.PI * 2;
      var dist = 70 + Math.random() * 140;
      p.style.setProperty("--dx", (Math.cos(angle) * dist).toFixed(1) + "px");
      p.style.setProperty("--dy", (Math.sin(angle) * dist - 30).toFixed(1) + "px");
      p.style.setProperty("--rot", (Math.random() * 720 - 360).toFixed(1) + "deg");
      p.style.background = CONFETTI_COLORS[i % CONFETTI_COLORS.length];
      p.style.animationDelay = (Math.random() * 0.25).toFixed(2) + "s";
      overlay.appendChild(p);
    }
    setTimeout(function () {
      if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
    }, 1700);
  }

  /* ---------- focus + scroll to the first invalid field ---------- */

  function focusFirstInvalid(form) {
    if (!form) return null;
    var first = form.querySelector(".float-field.invalid input, .float-field.invalid textarea");
    if (!first) return null;
    first.scrollIntoView({ behavior: "smooth", block: "center" });
    setTimeout(function () {
      first.focus({ preventScroll: true });
    }, 250);
    return first;
  }

  window.FormKit = {
    fieldOf: fieldOf,
    clearState: clearState,
    markInvalid: markInvalid,
    markValid: markValid,
    validate: validate,
    wireLive: wireLive,
    showPasswordToggle: showPasswordToggle,
    strengthMeter: strengthMeter,
    maskCardNumber: maskCardNumber,
    maskDigits: maskDigits,
    maskMonth: maskMonth,
    luhn: luhn,
    confetti: confetti,
    focusFirstInvalid: focusFirstInvalid
  };
})();
