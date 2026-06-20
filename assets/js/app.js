/**
 * Controles JavaScript communs : menu mobile, confirmation de suppression,
 * validation cote client des formulaires, disparition des messages flash.
 */
document.addEventListener('DOMContentLoaded', function () {

    // --- Menu lateral (mobile) ---
    var burger = document.getElementById('burger');
    var sidebar = document.getElementById('sidebar');
    if (burger && sidebar) {
        burger.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // --- Disparition automatique des messages flash ---
    document.querySelectorAll('.alert').forEach(function (alertBox) {
        setTimeout(function () { alertBox.style.display = 'none'; }, 6000);
    });

    // --- Confirmation avant action destructive (data-confirm="message") ---
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // --- Validation generique des formulaires marques .needs-validation ---
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var valid = true;

            form.querySelectorAll('[required]').forEach(function (field) {
                var value = field.value.trim();
                if (value === '') {
                    valid = false;
                    field.classList.add('invalid');
                } else {
                    field.classList.remove('invalid');
                }
            });

            form.querySelectorAll('[data-type="number"]').forEach(function (field) {
                if (field.value !== '' && isNaN(field.value.replace(',', '.'))) {
                    valid = false;
                    field.classList.add('invalid');
                }
            });

            form.querySelectorAll('[data-type="email"]').forEach(function (field) {
                if (field.value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                    valid = false;
                    field.classList.add('invalid');
                }
            });

            if (!valid) {
                e.preventDefault();
                var firstInvalid = form.querySelector('.invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
                var msg = form.querySelector('.form-error-summary');
                if (msg) {
                    msg.textContent = 'Veuillez corriger les champs en surbrillance avant de continuer.';
                    msg.style.display = 'block';
                }
            }
        });
    });

    // --- Recherche instantanee dans un tableau (data-search-target="#monTableau") ---
    document.querySelectorAll('[data-search-target]').forEach(function (input) {
        var table = document.querySelector(input.getAttribute('data-search-target'));
        if (!table) { return; }
        input.addEventListener('keyup', function () {
            var term = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(term) > -1 ? '' : 'none';
            });
        });
    });
});
