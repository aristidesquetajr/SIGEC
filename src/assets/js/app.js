/* ============================================================
   SIGEC — interacções de interface (JavaScript puro)
   ============================================================ */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initMenu();
        initAlerts();
        initConfirms();
        initFilters();
        initOnce();
        initDateDefaults();
    });

    function initMenu() {
        var sidebar = document.getElementById('sidebar');
        var toggle = document.querySelector('[data-menu-toggle]');
        var overlay = document.querySelector('[data-menu-close]');

        if (!sidebar || !toggle) {
            return;
        }

        function open() {
            sidebar.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
            if (overlay) {
                overlay.hidden = false;
            }
            document.body.style.overflow = 'hidden';
        }

        function close() {
            sidebar.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            if (overlay) {
                overlay.hidden = true;
            }
            document.body.style.overflow = '';
        }

        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });

        if (overlay) {
            overlay.addEventListener('click', close);
        }

        sidebar.querySelectorAll('.nav__link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.matchMedia('(max-width: 980px)').matches) {
                    close();
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            }
        });
    }

    function initAlerts() {
        document.querySelectorAll('[data-flash]').forEach(function (alerta) {
            var fechar = alerta.querySelector('[data-dismiss]');

            if (fechar) {
                fechar.addEventListener('click', function () {
                    alerta.remove();
                });
            }

            window.setTimeout(function () {
                alerta.style.transition = 'opacity .35s ease, transform .35s ease';
                alerta.style.opacity = '0';
                alerta.style.transform = 'translateY(-6px)';
                window.setTimeout(function () {
                    alerta.remove();
                }, 380);
            }, 8000);
        });
    }

    function initConfirms() {
        document.querySelectorAll('[data-confirm]').forEach(function (elemento) {
            var evento = elemento.tagName === 'FORM' ? 'submit' : 'click';

            elemento.addEventListener(evento, function (event) {
                var mensagem = elemento.getAttribute('data-confirm') || 'Confirma esta operação?';

                if (!window.confirm(mensagem)) {
                    event.preventDefault();
                }
            });
        });
    }

    function initFilters() {
        document.querySelectorAll('[data-filter-target]').forEach(function (input) {
            var seletor = input.getAttribute('data-filter-target');
            var tabela = document.querySelector(seletor);

            if (!tabela) {
                return;
            }

            var linhas = Array.prototype.slice.call(tabela.querySelectorAll('tbody tr'));

            input.addEventListener('input', function () {
                var termo = input.value.toLowerCase().trim();

                linhas.forEach(function (linha) {
                    var corresponde = linha.textContent.toLowerCase().indexOf(termo) !== -1;
                    linha.hidden = !corresponde;
                });
            });
        });
    }

    function initOnce() {
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var botao = form.querySelector('button[type="submit"]');

                if (botao) {
                    window.setTimeout(function () {
                        botao.disabled = true;
                        botao.classList.add('is-loading');
                        botao.textContent = 'A processar…';
                    }, 0);
                }
            });
        });
    }

    function initDateDefaults() {
        document.querySelectorAll('input[type="date"][data-default-today]').forEach(function (input) {
            if (!input.value) {
                var hoje = new Date();
                var ano = hoje.getFullYear();
                var mes = String(hoje.getMonth() + 1).padStart(2, '0');
                var dia = String(hoje.getDate()).padStart(2, '0');
                input.value = ano + '-' + mes + '-' + dia;
            }
        });
    }
})();
