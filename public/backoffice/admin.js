(function () {
    'use strict';

    var body = document.body;

    // Navigation mobile
    document.querySelectorAll('[data-nav-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            body.classList.toggle('adm-nav-open');
        });
    });

    // Menu utilisateur : fermeture au clic extérieur et à Échap
    document.querySelectorAll('[data-user-menu]').forEach(function (menu) {
        document.addEventListener('click', function (event) {
            if (menu.open && !menu.contains(event.target)) {
                menu.open = false;
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) {
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
    });

    // Menu : la page affichée est toujours visible dans la barre latérale.
    var sidebar = document.querySelector('.adm-sidebar');
    var currentLink = sidebar && sidebar.querySelector('.adm-nav-link.is-active');
    if (currentLink) {
        sidebar.scrollTop += currentLink.getBoundingClientRect().top - sidebar.getBoundingClientRect().top - sidebar.clientHeight / 2;
    }

    // Lignes cliquables : toute la ligne ouvre la fiche, sauf les liens, boutons et cases qu'elle contient.
    document.querySelectorAll('tr[data-href]').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, label, summary') || String(window.getSelection())) { return; }
            if (event.ctrlKey || event.metaKey) { window.open(row.getAttribute('data-href')); return; }
            window.location.href = row.getAttribute('data-href');
        });
    });

    // Recherche globale (Ctrl+K) : pages filtrées ici, membres et clubs demandés au serveur.
    var palette = document.querySelector('[data-palette]');
    if (palette && typeof palette.showModal === 'function') {
        var field = palette.querySelector('[data-palette-input]');
        var results = palette.querySelector('[data-palette-results]');
        var pages = JSON.parse(palette.querySelector('[data-palette-pages]').textContent);
        var plain = function (text) { return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
        var timer = null;
        var latest = 0;

        var render = function (groups, pending) {
            results.textContent = '';
            groups.forEach(function (group) {
                var title = document.createElement('h3');
                title.textContent = group.title;
                results.appendChild(title);
                group.items.forEach(function (item) {
                    var link = document.createElement('a');
                    link.href = item.url;
                    link.textContent = item.label;
                    var detail = document.createElement('small');
                    detail.textContent = item.detail;
                    link.appendChild(detail);
                    results.appendChild(link);
                });
            });
            if (!groups.length) {
                var empty = document.createElement('p');
                empty.textContent = pending ? 'Recherche…' : 'Aucun résultat.';
                results.appendChild(empty);
            }
        };

        var search = function () {
            var term = field.value.trim();
            var words = plain(term).split(/\s+/);
            var found = pages.filter(function (page) {
                var text = plain(page.label + ' ' + page.detail);
                return words.every(function (word) { return text.indexOf(word) !== -1; });
            }).slice(0, term ? 8 : 12);
            var groups = found.length ? [{ title: 'Pages', items: found }] : [];
            var request = ++latest;

            clearTimeout(timer);
            render(groups, term.length > 1);
            if (term.length < 2) { return; }
            timer = setTimeout(function () {
                fetch(palette.getAttribute('data-url') + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } })
                    .then(function (response) { return response.ok ? response.json() : { groups: [] }; })
                    .catch(function () { return { groups: [] }; })
                    .then(function (data) { if (request === latest) { render(groups.concat(data.groups), false); } });
            }, 200);
        };

        var openPalette = function () {
            if (palette.open) { return; }
            field.value = '';
            search();
            palette.showModal();
            field.focus();
        };

        document.querySelectorAll('[data-palette-open]').forEach(function (button) { button.addEventListener('click', openPalette); });
        palette.querySelector('[data-palette-close]').addEventListener('click', function () { palette.close(); });
        palette.addEventListener('mousedown', function (event) { if (event.target === palette) { palette.close(); } });
        document.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); openPalette(); }
        });
        field.addEventListener('input', search);
        palette.addEventListener('keydown', function (event) {
            var links = Array.prototype.slice.call(results.querySelectorAll('a'));
            var index = links.indexOf(document.activeElement);
            if (event.key === 'Enter' && document.activeElement === field && links[0]) { event.preventDefault(); links[0].click(); }
            if (event.key === 'ArrowDown' && links.length) { event.preventDefault(); links[Math.min(index + 1, links.length - 1)].focus(); }
            if (event.key === 'ArrowUp') { event.preventDefault(); (index > 0 ? links[index - 1] : field).focus(); }
        });
    }

    // Téléphone : chaque ligne de tableau devient une carte ; l'en-tête de colonne est recopié devant chaque valeur (voir .is-cards).
    document.querySelectorAll('table.tbl').forEach(function (table) {
        var rows = table.tHead ? table.tHead.rows : [];
        if (rows.length !== 1 || table.querySelector('[rowspan]') || rows[0].querySelector('[colspan]')) { return; }
        var labels = Array.prototype.map.call(rows[0].cells, function (cell) { return cell.textContent.trim(); });
        Array.prototype.forEach.call(table.tBodies, function (body) {
            Array.prototype.forEach.call(body.rows, function (row) {
                if (row.cells.length !== labels.length) { return; }
                var main = labels[0] === '' ? 1 : 0;
                Array.prototype.forEach.call(row.cells, function (cell, index) {
                    if (index <= main || labels[index] === '') { return; }
                    // Un seul bloc à droite de l'étiquette, quel que soit le contenu de la cellule.
                    var value = document.createElement('div');
                    while (cell.firstChild) { value.appendChild(cell.firstChild); }
                    cell.appendChild(value);
                    cell.setAttribute('data-label', labels[index]);
                });
            });
        });
        table.classList.add('is-cards');
    });

    // Actions groupées : la barre [data-bulk-bar] n'apparaît qu'avec une sélection, et la confirmation rappelle le nombre choisi.
    document.querySelectorAll('[data-bulk-bar]').forEach(function (bar) {
        var form = bar.closest('form');
        var refresh = function () {
            var count = form.querySelectorAll('input[data-check-item]:checked').length;
            bar.hidden = count === 0 && !form.querySelector('[data-bulk-all]:checked');
            var all = form.querySelector('[data-bulk-all]:checked');
            var total = all ? Number(all.getAttribute('data-bulk-all')) : count;
            var text = total + ' ' + bar.getAttribute(total > 1 ? 'data-bulk-many' : 'data-bulk-one');
            bar.querySelector('[data-bulk-count]').textContent = text;
            form.setAttribute('data-confirm-title', text);
        };
        form.addEventListener('change', refresh);
        refresh();
    });

    // Tout cocher / décocher (case [data-check-all] et cases [data-check-item] du même formulaire)
    document.querySelectorAll('[data-check-all]').forEach(function (master) {
        master.addEventListener('change', function () {
            var scope = master.closest('form') || document;
            scope.querySelectorAll('input[data-check-item]:not(:disabled)').forEach(function (box) {
                box.checked = master.checked;
            });
        });
    });

    // Dialogue de confirmation (formulaires portant data-confirm)
    var dialog = document.getElementById('confirm-dialog');
    var pendingForm = null;

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm') || !dialog) {
            return;
        }
        if (form.dataset.confirmed === '1') {
            return;
        }
        event.preventDefault();
        pendingForm = form;
        dialog.querySelector('[data-confirm-title]').textContent = form.getAttribute('data-confirm-title') || 'Confirmer cette action';
        dialog.querySelector('[data-confirm-text]').textContent = form.getAttribute('data-confirm');
        dialog.showModal();
    });

    if (dialog) {
        dialog.addEventListener('click', function (event) {
            var action = event.target.closest('[data-confirm-action]');
            if (!action) {
                return;
            }
            var proceed = action.getAttribute('data-confirm-action') === 'yes';
            dialog.close();
            if (proceed && pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
            pendingForm = null;
        });
    }

    // Fenetres modales de formulaire : [data-modal-open="id"] ouvre, [data-modal-close] ferme, [data-modal-autoopen] s'ouvre au chargement (erreurs).
    document.querySelectorAll('[data-modal-open]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            var modal = document.getElementById(trigger.getAttribute('data-modal-open'));
            if (modal && typeof modal.showModal === 'function') { modal.showModal(); }
        });
    });
    document.querySelectorAll('dialog.modal').forEach(function (modal) {
        modal.querySelectorAll('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () { modal.close(); });
        });
        modal.addEventListener('mousedown', function (event) {
            if (event.target === modal) { modal.close(); }
        });
        if (modal.hasAttribute('data-modal-autoopen') && typeof modal.showModal === 'function') { modal.showModal(); }
    });

    // Champ logo : choix du fichier, apercu immediat, controle du format et de la taille avant l'envoi.
    document.querySelectorAll('[data-logo-field]').forEach(function (field) {
        var input = field.querySelector('[data-logo-input]');
        var pick = field.querySelector('[data-logo-pick]');
        var preview = field.querySelector('[data-logo-preview]');
        var placeholder = field.querySelector('[data-logo-placeholder]');
        var label = field.querySelector('[data-logo-name]');
        var error = field.querySelector('[data-logo-error]');
        var remove = field.querySelector('[data-logo-remove]');
        var maxBytes = (parseFloat(field.getAttribute('data-max-mb')) || 3) * 1024 * 1024;
        var allowed = ['image/png', 'image/jpeg', 'image/webp'];
        var objectUrl = null;

        if (!input || !pick) { return; }

        var fail = function (message) {
            input.value = '';
            error.textContent = message;
            error.hidden = false;
        };

        pick.addEventListener('click', function () { input.click(); });

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            error.hidden = true;
            if (!file) { return; }
            if (allowed.indexOf(file.type) === -1) { return fail('Format non accepté : choisissez un fichier jpg, png ou webp.'); }
            if (file.size > maxBytes) { return fail('Fichier trop lourd (' + (file.size / 1048576).toFixed(1).replace('.', ',') + ' Mo) : ' + (maxBytes / 1048576) + ' Mo maximum.'); }

            if (objectUrl) { URL.revokeObjectURL(objectUrl); }
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
            if (placeholder) { placeholder.hidden = true; }
            if (label) { label.textContent = file.name; }
            if (remove) { remove.checked = false; }
        });

        if (remove) {
            remove.addEventListener('change', function () {
                if (remove.checked) {
                    input.value = '';
                    error.hidden = true;
                }
            });
        }
    });

    // Selects dependants: <select data-depends-on="entity_id"> avec options data-parent="ID"
    document.querySelectorAll('select[data-depends-on]').forEach(function (child) {
        var parent = document.querySelector('[name="' + child.getAttribute('data-depends-on') + '"]');
        if (!parent) {
            return;
        }
        var refresh = function () {
            var parentValue = parent.value;
            Array.prototype.forEach.call(child.options, function (option) {
                var optionParent = option.getAttribute('data-parent');
                var visible = !option.value || !parentValue || !optionParent || optionParent === parentValue;
                option.hidden = !visible;
                option.disabled = !visible;
                if (!visible && option.selected) {
                    child.value = '';
                }
            });
        };
        parent.addEventListener('change', refresh);
        refresh();
    });

    // Onglets d'un formulaire : sans JavaScript tous les panneaux restent visibles.
    document.querySelectorAll('[data-tabset]').forEach(function (set) {
        var tabs = Array.prototype.slice.call(set.querySelectorAll('[role="tab"]'));
        var panels = {};
        var storeKey = 'admin-tab:' + window.location.pathname;

        tabs.forEach(function (tab) {
            panels[tab.getAttribute('aria-controls')] = document.getElementById(tab.getAttribute('aria-controls'));
        });

        var show = function (tab, focus) {
            tabs.forEach(function (other) {
                var active = other === tab;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-selected', active ? 'true' : 'false');
                other.tabIndex = active ? 0 : -1;
                panels[other.getAttribute('aria-controls')].hidden = !active;
            });
            if (focus) { tab.focus(); }
            try { window.sessionStorage.setItem(storeKey, tab.getAttribute('aria-controls')); } catch (e) { /* stockage indisponible */ }
        };

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { show(tab, false); });
            tab.addEventListener('keydown', function (event) {
                var next = null;
                if (event.key === 'ArrowRight') { next = tabs[(index + 1) % tabs.length]; }
                if (event.key === 'ArrowLeft') { next = tabs[(index - 1 + tabs.length) % tabs.length]; }
                if (next) { event.preventDefault(); show(next, true); }
            });
        });

        // Onglet affiché : celui qui contient la première erreur, sinon le dernier utilisé, sinon le premier.
        var initial = tabs[0];
        var failing = tabs.filter(function (tab) { return panels[tab.getAttribute('aria-controls')].querySelector('.has-error, p.error'); })[0];
        var remembered = null;
        try { remembered = window.sessionStorage.getItem(storeKey); } catch (e) { /* stockage indisponible */ }

        if (failing) {
            initial = failing;
        } else if (remembered) {
            initial = tabs.filter(function (tab) { return tab.getAttribute('aria-controls') === remembered; })[0] || tabs[0];
        }

        show(initial, false);
    });

    // Alertes de succes auto-masquees
    document.querySelectorAll('.alert-success[data-autohide]').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .4s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 450);
        }, 5000);
    });
})();
