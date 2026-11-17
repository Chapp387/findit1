<?php /** FindIt - Page footer. */ ?>
</main>

<footer class="site-footer">
    <div class="container">
        <p><strong>FindIt</strong> &middot; Campus Lost and Found Management System</p>
        <p class="muted">Found something? Hand it in at the Security Office or report it online.</p>
    </div>
</footer>

<script>
// Show a preview of the chosen photo before the form is submitted.
document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
        var img = document.getElementById(input.dataset.preview);
        if (input.files && input.files[0]) {
            if (input.files[0].size > 2 * 1024 * 1024) {
                alert('This photo is larger than 2 MB. Please choose a smaller one.');
                input.value = '';
                img.hidden = true;
                return;
            }
            img.src = URL.createObjectURL(input.files[0]);
            img.hidden = false;
        }
    });
});

// Ask for confirmation before dangerous actions (delete, reject, ...).
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
</script>
</body>
</html>
