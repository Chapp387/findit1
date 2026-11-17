/**
 * FindIt - the only JavaScript in the app. Everything works without it;
 * these are small conveniences.
 */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Mobile menu button (shows/hides the navigation on small screens).
    var toggle = document.querySelector('.nav-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            document.body.classList.toggle('nav-open', !open);
        });
    }

    // 2. Close open dropdown menus (<details class="menu">) on outside click or Escape.
    document.addEventListener('click', function (event) {
        document.querySelectorAll('details.menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) { menu.removeAttribute('open'); }
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') { return; }
        document.querySelectorAll('details.menu[open]').forEach(function (menu) {
            menu.removeAttribute('open');
            menu.querySelector('summary').focus();
        });
    });

    // 3. Photo preview before upload, with a friendly size check (the server checks again).
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.getElementById(input.dataset.preview);
            var note = document.getElementById(input.dataset.preview + '-note');
            var file = input.files && input.files[0];
            if (note) { note.textContent = ''; }
            if (!file) { img.hidden = true; return; }
            if (file.size > 2 * 1024 * 1024) {
                if (note) { note.textContent = 'That photo is over 2 MB. Try a smaller one or a screenshot of it.'; }
                input.value = '';
                img.hidden = true;
                return;
            }
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        });
    });

    // 4. Ask before destructive actions (forms with data-confirm="...").
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
        });
    });

    // 5. "Filters" button on phones: shows/hides the extra filters of a toolbar.
    document.querySelectorAll('.toolbar__toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var open = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!open));
            button.closest('.toolbar').classList.toggle('is-open', !open);
        });
    });

    // 6. Login page: click a demo account to fill in the form.
    document.querySelectorAll('[data-fill-email]').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('email').value = button.dataset.fillEmail;
            document.getElementById('password').value = button.dataset.fillPassword;
            document.getElementById('password').focus();
        });
    });
});
