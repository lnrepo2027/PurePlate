// Client-side validation with Bootstrap styles.
// The server (PHP) still checks everything again - never trust only the browser.
document.querySelectorAll(".needs-validation").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        var password = form.querySelector("#password");
        var confirm = form.querySelector("#confirm_password");

        if (confirm) {
            confirm.setCustomValidity(confirm.value === password.value ? "" : "Passwords do not match.");
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add("was-validated");
    });
});
