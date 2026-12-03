/* StageConnect : interactions (JavaScript natif, sans dépendance).
   Chaque bloc est indépendant et ne s'active que si l'élément existe dans la page. */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Icônes minimales pour les éléments créés en JS ---------- */
    var svg = function (d, taille) {
        return '<svg class="icon" width="' + taille + '" height="' + taille + '" viewBox="0 0 24 24" fill="none" ' +
            'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>';
    };
    var ICONES = {
        check: '<path d="m20 6-11 11-5-5"/>',
        x: '<path d="M18 6 6 18M6 6l12 12"/>'
    };

    /* ---------- 1. Barre de navigation : ombre au défilement ---------- */
    var nav = $('#navbar');
    if (nav) {
        var onScroll = function () { nav.classList.toggle('is-scrolled', window.scrollY > 8); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* ---------- 2. Notifications (toasts) ---------- */
    var pile = $('#toasts');

    function fermerToast(t) {
        if (!t || t.classList.contains('is-leaving')) { return; }
        t.classList.add('is-leaving');
        setTimeout(function () { t.remove(); }, reduit ? 0 : 250);
    }

    function programmerToast(t) {
        var minuterie = setTimeout(function () { fermerToast(t); }, 4500);
        t.addEventListener('mouseenter', function () { clearTimeout(minuterie); });
        var bouton = $('.sc-toast-close', t);
        if (bouton) { bouton.addEventListener('click', function () { fermerToast(t); }); }
    }

    function toast(message, type) {
        if (!pile) { return; }
        type = type || 'success';
        var t = document.createElement('div');
        t.className = 'sc-toast sc-toast-' + type;
        t.setAttribute('role', 'status');
        t.innerHTML = '<span class="sc-toast-icon">' + svg(type === 'success' ? ICONES.check : ICONES.x, 16) + '</span>' +
            '<span class="sc-toast-text"></span>' +
            '<button type="button" class="sc-toast-close" aria-label="Fermer">' + svg(ICONES.x, 14) + '</button>';
        $('.sc-toast-text', t).textContent = message;
        pile.appendChild(t);
        programmerToast(t);
    }
    $$('.sc-toast', pile || document).forEach(programmerToast);

    /* ---------- 3. Confirmation avant action sensible : <form data-confirm="Message"> ---------- */
    var dialogue = null;

    function creerDialogue() {
        var d = document.createElement('dialog');
        d.className = 'sc-dialog';
        d.innerHTML = '<form method="dialog">' +
            '<div class="sc-dialog-body"><h2 id="dlg-titre">Confirmer</h2><p id="dlg-texte"></p></div>' +
            '<div class="sc-dialog-actions">' +
            '<button type="submit" value="non" class="btn btn-outline-ink">Annuler</button>' +
            '<button type="submit" value="oui" class="btn btn-soft-danger" id="dlg-ok">Confirmer</button>' +
            '</div></form>';
        d.setAttribute('aria-labelledby', 'dlg-titre');
        document.body.appendChild(d);
        return d;
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed === '1') { return; }
        e.preventDefault();
        if (typeof HTMLDialogElement === 'undefined') {
            if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.submit(); }
            return;
        }
        dialogue = dialogue || creerDialogue();
        $('#dlg-titre', dialogue).textContent = form.dataset.confirmTitle || 'Confirmer';
        $('#dlg-texte', dialogue).textContent = form.dataset.confirm;
        $('#dlg-ok', dialogue).textContent = form.dataset.confirmOk || 'Confirmer';
        dialogue.returnValue = '';
        dialogue.onclose = function () {
            if (dialogue.returnValue === 'oui') { form.dataset.confirmed = '1'; form.submit(); }
        };
        dialogue.showModal();
    });

    /* ---------- 4. Afficher / masquer le mot de passe ---------- */
    $$('[data-toggle-password]').forEach(function (btn) {
        var champ = document.getElementById(btn.dataset.togglePassword);
        if (!champ) { return; }
        btn.addEventListener('click', function () {
            var visible = champ.type === 'text';
            champ.type = visible ? 'password' : 'text';
            btn.textContent = visible ? 'Afficher' : 'Masquer';
            btn.setAttribute('aria-pressed', visible ? 'false' : 'true');
        });
    });

    /* ---------- 5. Force du mot de passe ---------- */
    $$('input[data-strength]').forEach(function (champ) {
        var barre = document.getElementById(champ.dataset.strength);
        if (!barre) { return; }
        var libelle = $('.strength-label', barre.parentNode);
        var textes = ['', 'Faible', 'Moyen', 'Bien', 'Très bien'];
        champ.addEventListener('input', function () {
            var v = champ.value, score = 0;
            if (v.length >= 8) { score++; }
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { score++; }
            if (/\d/.test(v)) { score++; }
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) { score++; }
            if (!v) { score = 0; }
            barre.dataset.level = score;
            if (libelle) { libelle.textContent = textes[score] + (v.length > 0 && v.length < 8 ? ' (8 caractères minimum)' : ''); }
        });
    });

    /* ---------- 6. Choix du profil à l'inscription ---------- */
    var roles = $$('input[name="role"][data-bloc]');
    if (roles.length) {
        var blocs = $$('[data-role-bloc]');
        var majRole = function (animer) {
            var choisi = (roles.filter(function (r) { return r.checked; })[0] || {}).value;
            blocs.forEach(function (b) {
                var actif = b.dataset.roleBloc === choisi;
                b.classList.toggle('d-none', !actif);
                if (actif && animer) { b.classList.remove('bloc-anime'); void b.offsetWidth; b.classList.add('bloc-anime'); }
                $$('input, textarea, select', b).forEach(function (c) { c.disabled = !actif; });
            });
        };
        roles.forEach(function (r) { r.addEventListener('change', function () { majRole(true); }); });
        majRole(false);
    }

    /* ---------- 7. Compteur de caractères : <input data-counter="150"> ---------- */
    $$('[data-counter]').forEach(function (champ) {
        var max = parseInt(champ.dataset.counter, 10);
        var cible = document.createElement('div');
        cible.className = 'counter';
        champ.insertAdjacentElement('afterend', cible);
        var maj = function () {
            var n = champ.value.length;
            cible.textContent = n + ' / ' + max;
            cible.classList.toggle('is-near', n > max * 0.9);
        };
        champ.addEventListener('input', maj);
        maj();
    });

    /* ---------- 8. Aperçu des compétences en pastilles ---------- */
    $$('input[data-chips]').forEach(function (champ) {
        var zone = document.getElementById(champ.dataset.chips);
        if (!zone) { return; }
        var precedent = [];
        var maj = function () {
            var mots = champ.value.split(',').map(function (m) { return m.trim(); }).filter(Boolean).slice(0, 12);
            if (mots.join('|') === precedent.join('|')) { return; }
            zone.innerHTML = '';
            mots.forEach(function (m) {
                var s = document.createElement('span');
                s.className = 'tag';
                s.textContent = m;
                zone.appendChild(s);
            });
            precedent = mots;
        };
        champ.addEventListener('input', maj);
        maj();
    });

    /* ---------- 9. Dépôt du CV : glisser-déposer + vérifications ---------- */
    $$('.dropzone').forEach(function (zone) {
        var input = $('input[type="file"]', zone);
        var nom = $('.file-name', zone);
        var taille = $('.file-size', zone);
        var retirer = $('.file-remove', zone);
        var erreur = zone.parentNode.querySelector('.dropzone-error');
        var MAX = 2 * 1024 * 1024;
        if (!input) { return; }

        var formater = function (o) { return o < 1048576 ? Math.max(1, Math.round(o / 1024)) + ' Ko' : (o / 1048576).toFixed(1) + ' Mo'; };
        var vider = function () { input.value = ''; zone.classList.remove('has-file'); };
        var verifier = function () {
            var f = input.files && input.files[0];
            if (erreur) { erreur.textContent = ''; }
            if (!f) { vider(); return; }
            var estPdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name);
            if (!estPdf) { vider(); if (erreur) { erreur.textContent = 'Ce fichier n’est pas un PDF.'; } return; }
            if (f.size > MAX) { vider(); if (erreur) { erreur.textContent = 'Ce PDF fait ' + formater(f.size) + ' : la limite est de 2 Mo.'; } return; }
            nom.textContent = f.name;
            taille.textContent = formater(f.size);
            zone.classList.add('has-file');
        };

        input.addEventListener('change', verifier);
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function () { zone.classList.remove('is-over'); });
        });
        if (retirer) {
            retirer.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); vider(); if (erreur) { erreur.textContent = ''; } });
        }
    });

    /* ---------- 10. Bouton « en cours » à l'envoi : <form data-loading="Envoi…"> ---------- */
    $$('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented || form.dataset.sent === '1') { e.preventDefault(); return; }
            form.dataset.sent = '1';
            var b = $('button[type="submit"], button:not([type])', form);
            if (b) {
                b.classList.add('is-loading');
                b.setAttribute('aria-disabled', 'true');
                var lib = $('.btn-text', b) || b;
                lib.textContent = form.dataset.loading;
            }
        });
    });

    /* ---------- 11. Recherche en direct sur l'accueil ---------- */
    var filtres = $('form[data-live]');
    var zoneRes = $('#resultats');
    if (filtres && zoneRes && window.fetch) {
        var compteur = $('#compteur');
        var attente = null, requete = 0;

        var charger = function () {
            var params = new URLSearchParams(new FormData(filtres));
            Array.from(params.keys()).forEach(function (k) { if (params.get(k) === '') { params.delete(k); } });
            var qs = params.toString();
            var id = ++requete;
            zoneRes.classList.add('is-loading');
            zoneRes.setAttribute('aria-busy', 'true');
            params.set('ajax', '1');
            fetch(filtres.getAttribute('action') + '?' + params.toString(), { headers: { 'X-Requested-With': 'fetch' } })
                .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
                .then(function (data) {
                    if (id !== requete) { return; }
                    zoneRes.innerHTML = data.html;
                    if (compteur) { compteur.textContent = data.libelle; }
                    history.replaceState(null, '', qs ? '?' + qs : location.pathname);
                })
                .catch(function () { if (id === requete) { toast('Impossible de charger les offres. Vérifie ta connexion.', 'danger'); } })
                .finally(function () {
                    if (id === requete) { zoneRes.classList.remove('is-loading'); zoneRes.removeAttribute('aria-busy'); }
                });
        };
        var planifier = function () { clearTimeout(attente); attente = setTimeout(charger, 250); };

        filtres.addEventListener('input', function (e) { if (e.target.type === 'text') { planifier(); } });
        filtres.addEventListener('change', function (e) { if (e.target.type !== 'text') { charger(); } });
        filtres.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(attente); charger(); });
        zoneRes.addEventListener('click', function (e) {
            var reset = e.target.closest('[data-reset]');
            if (!reset) { return; }
            e.preventDefault();
            filtres.reset();
            $$('input[name="mode"]', filtres).forEach(function (r) { r.checked = r.value === ''; });
            charger();
        });
    }

    /* ---------- 12. Changement de statut sans recharger la page : <form data-autosave> ---------- */
    $$('form[data-autosave]').forEach(function (form) {
        var select = $('select', form);
        if (!select || !window.fetch) { return; }
        var precedent = select.value;
        var okBtn = $('button[type="submit"]', form);
        if (okBtn) { okBtn.classList.add('d-none'); }

        select.addEventListener('change', function () {
            var valeur = select.value;
            select.classList.add('is-saving');
            fetch(form.getAttribute('action') || location.href, {
                method: 'POST',
                headers: { 'X-Requested-With': 'fetch' },
                body: new FormData(form)
            })
                .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
                .then(function (data) {
                    select.dataset.statut = valeur;
                    precedent = valeur;
                    toast(data.message || 'Statut mis à jour.');
                })
                .catch(function () {
                    select.value = precedent;
                    select.dataset.statut = precedent;
                    toast('Le statut n’a pas pu être modifié. Réessaie.', 'danger');
                })
                .finally(function () { select.classList.remove('is-saving'); });
        });
    });

    /* ---------- 13. Filtre instantané d'un tableau : <input data-table-filter="#id-tableau"> ---------- */
    $$('input[data-table-filter]').forEach(function (champ) {
        var table = $(champ.dataset.tableFilter);
        if (!table) { return; }
        var vide = $(champ.dataset.tableEmpty || '#aucun-resultat');
        champ.addEventListener('input', function () {
            var q = champ.value.trim().toLowerCase(), visibles = 0;
            $$('tbody tr', table).forEach(function (tr) {
                var ok = tr.textContent.toLowerCase().indexOf(q) !== -1;
                tr.classList.toggle('is-hidden', !ok);
                if (ok) { visibles++; }
            });
            if (vide) { vide.classList.toggle('d-none', visibles > 0); }
        });
    });

    /* ---------- 14. Chiffres qui montent : <span data-count-up="42"> ---------- */
    $$('[data-count-up]').forEach(function (el) {
        var cible = parseInt(el.dataset.countUp, 10) || 0;
        if (reduit || cible === 0) { el.textContent = cible; return; }
        var debut = null, duree = 700;
        var pas = function (t) {
            if (debut === null) { debut = t; }
            var p = Math.min((t - debut) / duree, 1);
            el.textContent = Math.round(cible * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { requestAnimationFrame(pas); }
        };
        el.textContent = '0';
        requestAnimationFrame(pas);
    });

    /* ---------- 15. Mode sombre ---------- */
    var bascule = $('#theme-toggle');
    if (bascule) {
        bascule.addEventListener('click', function () {
            var sombre = document.documentElement.getAttribute('data-theme') !== 'dark';
            document.documentElement.setAttribute('data-theme', sombre ? 'dark' : 'light');
            try { localStorage.setItem('sc-theme', sombre ? 'dark' : 'light'); } catch (e) {}
        });
    }
})();
