<?php

require __DIR__ . '/../src/bootstrap.php';

$title = 'Offres de stage';
$layout = 'hero';
$q = trim($_GET['q'] ?? '');
$lieu = trim($_GET['lieu'] ?? '');
$mode = $_GET['mode'] ?? '';
$duree = (int) ($_GET['duree'] ?? 0);

$sql = "SELECT o.*, u.nom AS entreprise
        FROM offre o
        JOIN utilisateur u ON u.id = o.id_entreprise
        WHERE o.statut = 'active' AND o.date_limite >= CURDATE()";
$params = [];

if ($q !== '') {
    $sql .= ' AND (o.titre LIKE :q1 OR o.description LIKE :q2 OR o.competences LIKE :q3)';
    $params += ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
}
if ($lieu !== '') {
    $sql .= ' AND o.lieu LIKE :lieu';
    $params['lieu'] = "%$lieu%";
}
if (isset(MODES[$mode])) {
    $sql .= ' AND o.mode = :mode';
    $params['mode'] = $mode;
}
if ($duree > 0) {
    $sql .= ' AND o.duree_mois <= :duree';
    $params['duree'] = $duree;
}
$sql .= ' ORDER BY o.cree_le DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$offres = $stmt->fetchAll();

/**
 * Génère les cartes d'offres (utilisé pour l'affichage normal et pour la recherche en direct).
 */
function render_offres(array $offres): string
{
    ob_start();
    if (!$offres) : ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('search', 28) ?></div>
            <h3>Aucune offre ne correspond</h3>
            <p>Essaie un autre mot-clé, une autre ville, ou retire un filtre.</p>
            <a class="btn btn-primary" href="/" data-reset>Voir toutes les offres</a>
        </div>
    <?php else : ?>
        <div class="offres-grid">
            <?php foreach ($offres as $i => $o) : ?>
                <?php [, $delaiTexte, $urgent] = delai($o['date_limite']); ?>
                <article class="offre-card" style="--i:<?= (int) $i ?>">
                    <?php if (!empty($o['cree_le']) && strtotime($o['cree_le']) > strtotime('-7 days')) : ?><span class="badge-new">Nouveau</span><?php endif; ?>
                    <div class="offre-card-head">
                        <?= avatar($o['entreprise']) ?>
                        <div>
                            <h3><a href="/offre.php?id=<?= (int) $o['id'] ?>"><?= e($o['titre']) ?></a></h3>
                            <div class="offre-sub">
                                <span><?= e($o['entreprise']) ?></span>
                                <span><?= icon('pin', 14) ?><?= e($o['lieu']) ?></span>
                            </div>
                        </div>
                    </div>
                    <p class="offre-desc"><?= e(mb_strimwidth($o['description'], 0, 115, '…')) ?></p>
                    <div class="tags">
                        <span class="tag tag-mode"><?= e(MODES[$o['mode']]) ?></span>
                        <span class="tag"><?= (int) $o['duree_mois'] ?> mois</span>
                        <?php foreach (array_slice(array_filter(array_map('trim', explode(',', $o['competences']))), 0, 3) as $c) : ?>
                            <span class="tag"><?= e($c) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="offre-foot">
                        <span class="delai<?= $urgent ? ' is-urgent' : '' ?>" title="Date limite : <?= date('d/m/Y', strtotime($o['date_limite'])) ?>">
                            <?= icon('clock', 15) ?><?= e($delaiTexte) ?>
                        </span>
                        <span class="voir">Voir l'offre <?= icon('arrow', 15) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif;

    return (string) ob_get_clean();
}

$nbOffres = count($offres);
$libelle = $nbOffres === 0 ? 'Aucune offre' : $nbOffres . ' offre' . ($nbOffres > 1 ? 's' : '');

// Recherche en direct : on renvoie seulement les cartes, sans la page complète
if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['html' => render_offres($offres), 'libelle' => $libelle], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../src/layout/header.php';
?>
<section class="hero" aria-labelledby="titre-accueil">
    <div class="container">
        <h1 id="titre-accueil">Trouve ton stage, suis chaque étape.</h1>
        <p class="hero-lead">Cherche une offre, postule avec ton CV et vois où en est ta candidature, au même endroit.</p>

        <form method="get" action="/" id="filtres" data-live role="search">
            <div class="search-bar">
                <?= icon('search', 22) ?>
                <input type="text" name="q" value="<?= e($q) ?>" placeholder="Poste ou compétence…"
                       autocomplete="off" aria-label="Mot-clé ou compétence">
                <button class="btn btn-accent btn-icon" type="submit"><span class="btn-label">Rechercher</span><?= icon('arrow', 18) ?></button>
            </div>
            <div class="filter-row">
                <div class="chips" role="radiogroup" aria-label="Mode de stage">
                    <input class="chip-input" type="radio" name="mode" id="mode-tous" value="" <?= !isset(MODES[$mode]) ? 'checked' : '' ?>>
                    <label class="chip" for="mode-tous">Tous</label>
                    <?php foreach (MODES as $key => $label) : ?>
                        <input class="chip-input" type="radio" name="mode" id="mode-<?= $key ?>" value="<?= $key ?>" <?= $mode === $key ? 'checked' : '' ?>>
                        <label class="chip" for="mode-<?= $key ?>"><?= e($label) ?></label>
                    <?php endforeach; ?>
                </div>
                <label class="field-inline"><?= icon('pin', 16) ?>
                    <input type="text" name="lieu" value="<?= e($lieu) ?>" placeholder="Ville" autocomplete="off" aria-label="Ville">
                </label>
                <label class="field-inline">Durée
                    <select name="duree" aria-label="Durée maximale en mois">
                        <option value="">Toutes</option>
                        <?php for ($d = 1; $d <= 12; $d++) : ?>
                            <option value="<?= $d ?>" <?= $duree === $d ? 'selected' : '' ?>>Jusqu'à <?= $d ?> mois</option>
                        <?php endfor; ?>
                    </select>
                </label>
            </div>
        </form>
    </div>
</section>

<div class="container pb-5">
    <div class="results-head">
        <h2>Offres de stage</h2>
        <span class="count" id="compteur" aria-live="polite"><?= e($libelle) ?></span>
    </div>
    <div id="resultats"><?= render_offres($offres) ?></div>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
