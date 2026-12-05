<?php
/**
 * EXPORT_LOGIC.PHP — Exports CSV (notes des spécimens, résonances calculées par le Séquenceur).
 * Format commun : UTF-8 avec BOM, séparateur « ; », décimales à la virgule (ouvrable dans Excel).
 * Les spécimens n'y figurent que par leur identifiant (ni pseudo, ni e-mail).
 */
require_once __DIR__ . '/core_db.php';
require_once __DIR__ . '/ratings_logic.php';   // CRITERIA

const EXPORT_ORACLE_ID = 'IA-ORACLE-001';

/** Ouvre un téléchargement CSV et renvoie le flux de sortie. */
function export_csv_start(string $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    header('X-Accel-Buffering: no');   // pas de mise en tampon : les lignes partent au fil du calcul
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");      // BOM : accents corrects dans Excel
    return $out;
}

function export_put($out, array $line): void {
    fputcsv($out, $line, ';', '"', '');
}

function export_num($v): string {
    return $v === null || $v === '' ? '' : str_replace('.', ',', (string)round((float)$v, 2));
}

function export_genres($raw): string {
    $g = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($g)) return '';
    return implode(', ', array_map(fn($x) => is_array($x) ? ($x['name'] ?? '') : (string)$x, $g));
}

/**
 * Notes (films + séries) d'un spécimen, ou de TOUS les spécimens (Oracle exclu) si $userId est null.
 * Chaque ligne porte l'ADN communautaire du contenu ('dna', avec '_n' = nombre de votes films).
 */
function export_ratings_rows(?string $userId = null): array {
    $whereR  = $userId === null ? 'r.user_id <> ?'  : 'r.user_id = ?';
    $whereSr = $userId === null ? 'sr.user_id <> ?' : 'sr.user_id = ?';
    $param   = [$userId ?? EXPORT_ORACLE_ID];

    $movieDna = [];
    foreach (db_fetch_all(
        "SELECT md.movie_id, md.criterio, md.avg_score, md.sample_size FROM movie_dna md
         WHERE md.movie_id IN (SELECT r.movie_id FROM ratings r WHERE {$whereR})", $param) as $d) {
        $mid = (int)$d['movie_id'];
        $movieDna[$mid][$d['criterio']] = $d['avg_score'];
        $movieDna[$mid]['_n'] = max($movieDna[$mid]['_n'] ?? 0, (int)$d['sample_size']);
    }
    $seriesDna = [];
    foreach (db_fetch_all(
        "SELECT sd.series_id, sd.criterio, sd.avg_score FROM series_dna sd
         WHERE sd.series_id IN (SELECT sr.series_id FROM series_ratings sr WHERE {$whereSr})", $param) as $d) {
        $seriesDna[(int)$d['series_id']][$d['criterio']] = $d['avg_score'];
    }

    $rows = [];
    foreach (db_fetch_all(
        "SELECT r.user_id, 'film' AS type, r.movie_id AS tmdb_id, r.movie_id AS local_id, m.title, m.year, m.genres,
                m.director AS people, r.like_score, r.is_liked, r.scores, r.prefs, r.rated_at
         FROM ratings r LEFT JOIN movies m ON m.tmdb_id = r.movie_id
         WHERE {$whereR}", $param) as $r) {
        $r['dna'] = $movieDna[(int)$r['local_id']] ?? [];
        $rows[] = $r;
    }
    foreach (db_fetch_all(
        "SELECT sr.user_id, 'serie' AS type, s.tmdb_id, sr.series_id AS local_id, s.title, s.year, s.genres,
                s.creator AS people, sr.like_score, sr.is_liked, sr.scores, sr.prefs, sr.rated_at
         FROM series_ratings sr LEFT JOIN series s ON s.id = sr.series_id
         WHERE {$whereSr}", $param) as $r) {
        $r['dna'] = $seriesDna[(int)$r['local_id']] ?? [];
        $rows[] = $r;
    }
    usort($rows, fn($a, $b) => [(string)$a['user_id'], (string)$b['rated_at']] <=> [(string)$b['user_id'], (string)$a['rated_at']]);
    return $rows;
}

/** Écrit les notes en CSV (une ligne par contenu noté). */
function export_ratings_write($out, array $rows): void {
    $header = ['user_id', 'type', 'tmdb_id', 'titre', 'annee', 'genres', 'realisateur_createur', 'appreciation', 'coup_de_coeur', 'note_le'];
    foreach (CRITERIA as $c) $header[] = 'moi_' . $c;
    foreach (CRITERIA as $c) $header[] = 'plu_' . $c;
    foreach (CRITERIA as $c) $header[] = 'adn_' . $c;
    $header[] = 'adn_nb_votes';
    export_put($out, $header);

    foreach ($rows as $r) {
        $scores = json_decode((string)$r['scores'], true) ?: [];
        $prefs  = json_decode((string)$r['prefs'], true) ?: [];
        $line = [
            $r['user_id'], $r['type'], $r['tmdb_id'], $r['title'] ?? '', $r['year'] ?? '', export_genres($r['genres'] ?? null),
            $r['people'] ?? '', $r['like_score'] ?? '', (int)($r['is_liked'] ?? 0), $r['rated_at'] ?? '',
        ];
        foreach (CRITERIA as $c) $line[] = export_num($scores[$c] ?? null);
        foreach (CRITERIA as $c) $line[] = array_key_exists($c, $prefs) && $prefs[$c] !== null ? (int)$prefs[$c] : '';
        foreach (CRITERIA as $c) $line[] = export_num($r['dna'][$c] ?? null);
        $line[] = $r['dna']['_n'] ?? '';
        export_put($out, $line);
    }
}
