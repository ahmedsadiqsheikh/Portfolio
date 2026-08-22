/* ============================================================
   PETBOT — Contact page behaviors
   Form validation states + masks use shared helpers from js/formkit.js
   ============================================================ */
(function () {
    "use strict";

    /* ---------- FAQ toggle (same behavior as the homepage) ---------- */
    // only define once so a future script.js load can't silently override us
    if (typeof window.toggleFaq !== "function") {
        window.toggleFaq = function (element) {
            var faqItem = element.parentElement;
            var isOpen = faqItem.classList.contains("open");
            document.querySelectorAll(".contact-faq .faq-item").forEach(function (item) {
                item.classList.remove("open");
            });
            if (!isOpen) faqItem.classList.add("open");
        };
    }

    // keyboard support for FAQ questions (Enter / Space)
    document.addEventListener("keydown", function (e) {
        if ((e.key === "Enter" || e.key === " ") &&
            e.target.classList && e.target.classList.contains("faq-question")) {
            e.preventDefault();
            window.toggleFaq(e.target);
        }
    });

    /* ---------- office timing: highlight today + open/closed status ---------- */
    document.addEventListener("DOMContentLoaded", function () {
        var today = new Date().getDay(); // 0 = Sunday ... 6 = Saturday
        var rows = document.querySelectorAll(".timing-row");
        rows.forEach(function (row) {
            if (parseInt(row.getAttribute("data-day"), 10) === today) {
                row.classList.add("today");
            }
        });

        function isOpenNow() {
            var d = new Date();
            var day = d.getDay();
            var mins = d.getHours() * 60 + d.getMinutes();
            if (day === 0) return false;                      // Sunday: closed
            if (day === 6) return mins >= 600 && mins < 960;  // Sat 10:00–16:00
            return mins >= 540 && mins < 1080;                // Mon–Fri 9:00–18:00
        }

        function updateStatus() {
            var badge = document.getElementById("openStatus");
            var text = document.getElementById("openStatusText");
            if (!badge || !text) return;
            badge.classList.remove("open", "closed");
            badge.classList.add(isOpenNow() ? "open" : "closed");
            text.textContent = isOpenNow() ? "We're open right now" : "Currently closed — send us a message";
        }

        updateStatus();
        // keep the badge accurate if the page stays open across closing time
        setInterval(updateStatus, 60000);
    });

    /* ---------- working contact form ---------- */
    document.addEventListener("DOMContentLoaded", function () {
        var form = document.getElementById("contactForm");
        if (!form) return;

        var fields = {
            name: document.getElementById("cfName"),
            email: document.getElementById("cfEmail"),
            subject: document.getElementById("cfSubject"),
            message: document.getElementById("cfMessage")
        };
        var counter = document.getElementById("msgCount");
        var btn = document.getElementById("cfSubmit");
        var formWrap = document.getElementById("cfFormWrap");
        var success = document.getElementById("cfSuccess");
        var again = document.getElementById("cfAgain");

        /* rule(value) -> error message, or "" when valid */
        var RULES = {
            name: function (v) { return v.trim().length >= 3 ? "" : "Please enter your name"; },
            email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? "" : "Please enter a valid email address"; },
            subject: function (v) { return v.trim() ? "" : "Please add a subject"; },
            message: function (v) { return v.trim().length >= 10 ? "" : "Message must be at least 10 characters"; }
        };

        // live validation: on blur + while typing after the field is touched
        Object.keys(fields).forEach(function (key) {
            FormKit.wireLive(fields[key], function (value) {
                return RULES[key](value);
            });
        });

        // live char counter
        if (counter && fields.message) {
            fields.message.addEventListener("input", function () {
                counter.textContent = fields.message.value.length + " / 500";
            });
        }

        function validate() {
            var ok = true;
            Object.keys(fields).forEach(function (key) {
                var msg = RULES[key](fields[key].value);
                if (msg) { FormKit.markInvalid(fields[key], msg); ok = false; }
                else { FormKit.markValid(fields[key]); }
            });
            return ok;
        }

        form.addEventListener("submit", function (e) {
            e.preventDefault();
            if (!validate()) {
                FormKit.focusFirstInvalid(form);
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';

            // simulate a network send; a real backend can replace this timeout
            setTimeout(function () {
                var msgs = JSON.parse(localStorage.getItem("petbotMessages") || "[]");
                msgs.push({
                    name: fields.name.value.trim(),
                    email: fields.email.value.trim(),
                    subject: fields.subject.value.trim(),
                    message: fields.message.value.trim(),
                    at: new Date().toISOString()
                });
                localStorage.setItem("petbotMessages", JSON.stringify(msgs));

                formWrap.classList.add("d-none");
                success.classList.remove("d-none");
                FormKit.confetti(success);
                success.scrollIntoView({ behavior: "smooth", block: "center" });
            }, 1200);
        });

        // reset for another message
        if (again) {
            again.addEventListener("click", function () {
                form.reset();
                if (counter) counter.textContent = "0 / 500";
                Object.keys(fields).forEach(function (key) {
                    FormKit.clearState(fields[key]);
                });
                success.classList.add("d-none");
                formWrap.classList.remove("d-none");
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-send-fill me-2"></i>Send message';
            });
        }
    });
})();
