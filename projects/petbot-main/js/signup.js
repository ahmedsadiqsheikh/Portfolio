// signup / login page validation (uses shared helpers from js/formkit.js)
(function () {
    "use strict";

    /* rule(value, form) -> error message, or "" when valid */
    const RULES = {
        name: function (v) {
            return v.trim().length >= 3 ? "" : "Please enter your full name";
        },
        email: function (v) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? "" : "Please enter a valid email address";
        },
        pass: function (v) {
            if (!v) return "Please enter a password";
            if (v.length < 6) return "Password must be at least 6 characters";
            return "";
        },
        pass2: function (v, form) {
            const pass = form ? form.querySelector('input[name="password"]') : null;
            if (!v) return "Please confirm your password";
            if (v !== (pass ? pass.value : "")) return "Passwords do not match";
            return "";
        }
    };

    // 0–5 strength score for the meter
    function passwordScore(v) {
        let s = 0;
        if (!v) return 0;
        if (v.length >= 6) s++;
        if (v.length >= 8) s++;
        if (/[A-Za-z]/.test(v) && /\d/.test(v)) s++;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        return s;
    }

    function ruleFor(field) {
        const input = field.querySelector("input");
        const rule = field.dataset.rule || (input && input.id);
        return RULES[rule] ? RULES[rule] : function () { return ""; };
    }

    function wireForm(formId, successId) {
        const form = document.getElementById(formId);
        if (!form) return;

        const fields = form.querySelectorAll(".float-field");
        const passInput = form.querySelector('input[name="password"]');
        const confirmInput = form.querySelector('input[name="password2"]');

        fields.forEach(function (f) {
            const input = f.querySelector("input");
            if (!input) return;

            // live validation: on blur + while typing after the field is touched
            FormKit.wireLive(input, function (value, formEl) {
                return ruleFor(f)(value, formEl);
            });

            // password extras: eye toggle on every password field,
            // strength meter on the main password only
            if (input.type === "password") FormKit.showPasswordToggle(input);
            if (input === passInput) FormKit.strengthMeter(input, passwordScore);
        });

        // keep "confirm password" in sync when the main password changes
        if (passInput && confirmInput) {
            passInput.addEventListener("input", function () {
                if (!confirmInput.value) return; // don't nag before it's touched
                FormKit.validate(confirmInput, function (value, formEl) {
                    return RULES.pass2(value, formEl);
                });
            });
        }

        form.addEventListener("submit", function (e) {
            e.preventDefault();
            let ok = true;

            fields.forEach(function (f) {
                const input = f.querySelector("input");
                if (!input) return;
                const msg = ruleFor(f)(input.value, form);
                if (msg) { FormKit.markInvalid(input, msg); ok = false; }
                else { FormKit.markValid(input); }
            });

            if (!ok) {
                FormKit.focusFirstInvalid(form);
                return;
            }

            // persist the account so the admin panel can list it as a customer
            if (formId === "signupForm") {
                try {
                    const accs = JSON.parse(localStorage.getItem("petbotAccounts") || "[]");
                    accs.push({
                        name: (form.querySelector('input[name="name"]') || {}).value ? form.querySelector('input[name="name"]').value.trim() : "Customer",
                        email: (form.querySelector('input[name="email"]') || {}).value ? form.querySelector('input[name="email"]').value.trim() : "",
                        pass: (form.querySelector('input[name="password"]') || {}).value || "",
                        joined: new Date().toISOString()
                    });
                    localStorage.setItem("petbotAccounts", JSON.stringify(accs));
                } catch (e) { /* non-critical */ }
            }

            // success: hide the form, reveal the success panel + confetti
            const success = document.getElementById(successId);
            form.classList.add("d-none");
            if (success) {
                success.classList.remove("d-none");
                FormKit.confetti(success);
            }
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        wireForm("signupForm", "suSuccess");
        wireForm("loginForm", "liSuccess");
    });
})();
