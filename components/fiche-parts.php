<?php
require_once __DIR__ . '/../functions/criteria.php';
/**
 * COMPONENTS/FICHE-PARTS.PHP
 * Briques partagées de la fiche : film, série, saison, épisode.
 * Les blocs « Où regarder » de la série et de l'épisode sont repris tels quels de l'ancien fiche.php.
 */

/** Libellés grammaticaux par type de contenu. */
function fiche_nouns(string $kind): array {
    switch ($kind) {
        case 'tv':      return ['this' => 'cette série',  'This' => 'Cette série',  'of' => 'de la série',  'rate' => 'Noter cette série'];
        case 'season':  return ['this' => 'cette saison', 'This' => 'Cette saison', 'of' => 'de la saison', 'rate' => 'Noter cette saison'];
        case 'episode': return ['this' => 'cet épisode',  'This' => 'Cet épisode',  'of' => "de l'épisode", 'rate' => 'Noter cet épisode'];
        default:        return ['this' => 'ce film',      'This' => 'Ce film',      'of' => 'du film',      'rate' => 'Noter ce film'];
    }
}

/** Les 8 critères du panneau de notation, depuis la définition unique (functions/criteria.php). */
function rate_panel_criteria(): array {
    $out = [];
    foreach (criteria_defs() as $key => $d) {
        $out[$key] = ['label' => $d['name'], 'left' => $d['neg'], 'right' => $d['pos'], 'desc' => $d['desc'],
                      'question' => $d['question'], 'likeq' => $d['likeq']];
    }
    return $out;
}

/** Section « Distribution » : une ligne défilante, comme les carrousels de l'accueil. */
function fiche_render_cast(array $cast, int $limit = 10): void {
    $cast = array_slice(array_values($cast), 0, $limit);
    if (!$cast) return;
    ?>
    <section class="fiche-section">
        <h3 class="fiche-section__title">Distribution</h3>
        <div class="h-scroll cast-row">
            <?php foreach ($cast as $actor) renderCastCard($actor); ?>
        </div>
    </section>
    <?php
}

/** Section « Saisons » d'une série : une ligne défilante de cartes. */
function fiche_render_seasons(array $seasons, int $tmdbId, array $ratedSeasons = [], bool $loggedIn = false): void {
    if (!$seasons) return;
    ?>
    <section class="fiche-section">
        <h3 class="fiche-section__title">Saisons</h3>
        <div class="h-scroll season-row">
            <?php foreach ($seasons as $s):
                $sNum   = (int)$s['season_number'];
                $sRated = isset($ratedSeasons[$sNum]);
                $poster = !empty($s['poster_path']) ? $s['poster_path'] : 'assets/no-poster.svg';
            ?>
            <a class="season-card" href="<?= h(content_url('tv', $tmdbId, $sNum)) ?>">
                <span class="season-card__poster">
                    <img src="<?= h($poster) ?>" alt="" loading="lazy" onerror="this.src='assets/no-poster.svg'">
                    <?php if ($sRated): ?><span class="season-card__done" title="Vous avez noté cette saison">✓</span><?php endif; ?>
                </span>
                <span class="season-card__name"><?= h($s['name']) ?></span>
                <span class="season-card__meta"><?= (int)$s['episode_count'] ?> épisode<?= (int)$s['episode_count'] > 1 ? 's' : '' ?></span>
                <?php if ($loggedIn): ?>
                    <span class="season-card__status<?= $sRated ? ' is-done' : '' ?>"><?= $sRated ? 'Notée' : 'À noter' ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

/** Section « Épisodes » d'une saison : une ligne défilante de cartes. */
function fiche_render_episodes(array $episodes, int $tmdbId, int $season): void {
    if (!$episodes) return;
    ?>
    <section class="fiche-section">
        <h3 class="fiche-section__title">Épisodes</h3>
        <div class="h-scroll episode-row">
            <?php foreach ($episodes as $ep):
                $still = !empty($ep['still_path']) ? $ep['still_path'] : 'assets/no-poster.svg';
                $bits  = array_filter([
                    !empty($ep['air_date']) ? $ep['air_date'] : null,
                    !empty($ep['runtime'])  ? (int)$ep['runtime'] . ' min' : null,
                ]);
            ?>
            <a class="episode-card" href="<?= h(content_url('tv', $tmdbId, $season, (int)$ep['episode_number'])) ?>">
                <span class="episode-card__still">
                    <img src="<?= h($still) ?>" alt="" loading="lazy" onerror="this.src='assets/no-poster.svg'">
                </span>
                <span class="episode-card__num">Épisode <?= (int)$ep['episode_number'] ?></span>
                <span class="episode-card__name"><?= h($ep['name']) ?></span>
                <?php if ($bits): ?><span class="episode-card__meta"><?= h(implode(' · ', $bits)) ?></span><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

/** Ligne défilante d'affiches (même genre, saga…). */
function fiche_render_movie_row(string $title, array $items, ?string $suffix = null): void {
    if (!$items) return;
    ?>
    <section class="fiche-section">
        <h3 class="fiche-section__title"><?= h($title) ?><?php if ($suffix): ?> <span class="fiche-section__suffix"><?= h($suffix) ?></span><?php endif; ?></h3>
        <div class="h-scroll">
            <?php foreach ($items as $item):
                renderMovieCard($item, [
                    'show_meta'    => true,
                    'show_badges'  => false,
                    'content_type' => $item['content_type'] ?? 'movie',
                    'is_current'   => !empty($item['is_current']),
                ]);
            endforeach; ?>
        </div>
    </section>
    <?php
}

/** « Où regarder ? » d'une série (providers TMDB/JustWatch + bouton VIP « Regarder la série »). */
function fiche_render_tv_watch(int $tmdbId, array $content, array $userPlatformIds, ?array $seriesStartEp): void {
    ?>
        <?php
        // Providers pour la série
        _ensure_provider_columns('series');
        $tvProviders = fetch_tmdb_series_watch_providers($tmdbId);
        $tvTitle     = $content['title'] ?? '';
        $tvYear      = (int)($content['year'] ?? 0);

        // YouTube
        $tvAllIds    = array_map(fn($p) => (int)$p['provider_id'],
            array_merge($tvProviders['flatrate'] ?? [], $tvProviders['buy'] ?? []));
        $tvRow       = db_fetch_one('SELECT youtube_id FROM series WHERE tmdb_id = ?', [$tmdbId]);
        $tvYoutubeId = 'NONE';
        if (!empty(array_intersect($tvAllIds, [188, 192]))) {
            $tvYoutubeId = ($tvRow['youtube_id'] !== null)
                ? $tvRow['youtube_id']
                : _fetch_and_cache_youtube_id($tmdbId, $tvTitle, $tvYear, 'series');
        }

        // JustWatch URL spécifique à la série
        $tvJwUrl = _justwatch_url($tvTitle, 'tv');

        // Trier flatrate : possédés en premier
        if (!empty($tvProviders['flatrate']) && !empty($userPlatformIds)) {
            usort($tvProviders['flatrate'], fn($a, $b) =>
                in_array((int)$b['provider_id'], $userPlatformIds) <=> in_array((int)$a['provider_id'], $userPlatformIds)
            );
        }

        $tvHasProviders = !empty($tvProviders['flatrate']) || !empty($tvProviders['buy']);
        if ($tvHasProviders || !empty($seriesStartEp)):
        ?>
        <div class="movie-streaming">
            <div class="watch-providers">
                <h3>OÙ REGARDER ?</h3>
                <?php if (!empty($tvProviders['flatrate'])): ?>
                    <div class="provider-section">
                        <span class="provider-type">Streaming</span>
                        <div class="provider-logos">
                            <?php foreach ($tvProviders['flatrate'] as $p):
                                _render_provider_link($p, $tvTitle, $tvYoutubeId, $tvJwUrl, 'tv', $userPlatformIds, true);
                            endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($tvProviders['buy'])): ?>
                    <div class="provider-section">
                        <span class="provider-type">Achat / Location</span>
                        <div class="provider-logos">
                            <?php foreach ($tvProviders['buy'] as $p):
                                _render_provider_link($p, $tvTitle, $tvYoutubeId, $tvJwUrl, 'tv', [], false);
                            endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($seriesStartEp)): ?>
                    <?php
                        $vsStartUrl = 'https://player.adnmovie.fr/embed/tv/' . (int)$tmdbId . '/'
                            . (int)$seriesStartEp['season_number'] . '/' . (int)$seriesStartEp['episode_number']
                            . '?ds_lang=fr,en&autonext=1';
                        $vsStartCtx = htmlspecialchars(json_encode([
                            'type'    => 'tv',
                            'tmdb_id' => (int)$tmdbId,
                            'season'  => (int)$seriesStartEp['season_number'],
                            'episode' => (int)$seriesStartEp['episode_number'],
                        ]), ENT_QUOTES);
                    ?>
                    <div class="provider-section" style="margin-top:10px;">
                        <span class="provider-type" style="opacity:0.4;">VIP</span>
                        <div class="provider-logos">
                            <button data-url="<?= h($vsStartUrl) ?>" data-ctx="<?= $vsStartCtx ?>"
                                    onclick="openVidsrcModal(this.dataset.url, JSON.parse(this.dataset.ctx))"
                                    style="background:none; border:1px solid rgba(255,255,255,0.15); color:rgba(255,255,255,0.45); font-size:0.6rem; cursor:pointer; text-transform:uppercase; letter-spacing:1px; padding:7px 12px; border-radius:8px; white-space:nowrap;">
                                ▶ Regarder la série
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($tvHasProviders): ?>
                <div class="justwatch-attribution">
                    <small>Données fournies par JustWatch via TMDB</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="movie-streaming">
            <p class="no-providers">Non disponible en streaming actuellement.</p>
        </div>
        <?php endif; ?>
    <?php
}

/** Bouton VIP « Lire l'épisode ». */
function fiche_render_episode_watch(array $content): void {
    ?>
    <?php if (function_exists('has_vip_access') && has_vip_access() && (!empty($content['tmdb_id']) || !empty($content['imdb_id']))): ?>
    <div class="movie-streaming" style="margin-top:20px;">
        <div class="watch-providers">
            <div class="provider-section">
                <span class="provider-type" style="opacity:0.4;">VIP</span>
                <div class="provider-logos">
                    <?php
                        $vsEpUrl = 'https://player.adnmovie.fr/embed/tv/'
                            . (int)$content['series_id'] . '/'
                            . (int)$content['season_number'] . '/'
                            . (int)$content['episode_number']
                            . '?ds_lang=fr,en&autonext=1';
                        $vsEpCtx = htmlspecialchars(json_encode([
                            'type'    => 'tv',
                            'tmdb_id' => (int)$content['series_id'],
                            'season'  => (int)$content['season_number'],
                            'episode' => (int)$content['episode_number'],
                        ]), ENT_QUOTES);
                    ?>
                    <button data-url="<?= h($vsEpUrl) ?>" data-ctx="<?= $vsEpCtx ?>"
                            onclick="openVidsrcModal(this.dataset.url, JSON.parse(this.dataset.ctx))"
                            style="background:none; border:1px solid rgba(255,255,255,0.15); color:rgba(255,255,255,0.45); font-size:0.6rem; cursor:pointer; text-transform:uppercase; letter-spacing:1px; padding:7px 12px; border-radius:8px; white-space:nowrap;">
                        ▶ Lire l'épisode
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php
}
