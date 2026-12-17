(function () {
    const messages = [
        // visite 1 — message par défaut, pas de badge
        null,
        // visite 2
        [__('page_404.n2eme_incident_detecte'), __('page_404.page_existe_deuxieme_constat_dossier')],
        // visite 3
        [__('page_404.recidive_confirmee'), __('page_404.revenez_souvent_ici_departement')],
        // visite 4
        [__('page_404.incident_4_signalement_automatique'), __('page_404.peut_etre_cherchez_quelque_chose')],
        // visite 5
        [__('page_404.dossier_classe_confidentiel'), __('page_404.bout_cinquieme_incident_demande_si')],
        // visite 6
        [__('page_404.anomalie_persistante'), __('page_404.sequence_ete_coupee_montage')],
        // visite 7
        [__('page_404.niveau_alerte_eleve'), __('page_404.sept_passages_projectionniste')],
        // visite 8
        [__('page_404.faites_partie_decor_maintenant'), __('page_404.page_existe_mais_si_peut_etre')],
        // visite 9
        [__('page_404.protocole_fantome_active'), __('page_404.neuf_visites_possible_soyez_meme')],
        // visite 10+
        [__('page_404.acces_interdit_archives_perdues'), __('page_404.connaissez_cet_endroit_mieux')],
    ];

    const count = parseInt(localStorage.getItem('moovie_404_count') || '0', 10) + 1;
    localStorage.setItem('moovie_404_count', count);

    const idx = Math.min(count - 1, messages.length - 1);
    const entry = messages[idx];

    if (entry) {
        const badge = document.getElementById('incidentBadge');
        const msg   = document.getElementById('errorMsg');
        badge.textContent = entry[0];
        badge.style.display = 'inline-block';
        msg.textContent = entry[1];
    }
})();
