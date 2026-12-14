document.addEventListener('DOMContentLoaded', function () {
    const opt = document.getElementById('nvsfl-survey-newsletter-optin');
    const email = document.getElementById('nvsfl-survey-email');
    if (!opt || !email) return;
    function sync() { email.required = opt.checked; }
    opt.addEventListener('change', sync); sync();
});
