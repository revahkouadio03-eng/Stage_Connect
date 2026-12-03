<?php

require __DIR__ . '/../../src/bootstrap.php';

$user = require_login('etudiant');
$title = 'Mes candidatures';

$stmt = db()->prepare(
    'SELECT c.*, o.titre, o.lieu, u.nom AS entreprise
     FROM candidature c
     JOIN offre o ON o.id = c.id_offre
     JOIN utilisateur u ON u.id = o.id_entreprise
     WHERE c.id_etudiant = ?
     ORDER BY c.cree_le DESC'
);
$stmt->execute([$user['id']]);
$candidatures = $stmt->fetchAll();

$nb = count($candidatures);
$decisions = count(array_filter($candidatures, static fn($c) => in_array($c['statut'], ['acceptee', 'refusee'], true)));

require __DIR__ . '/../../src/layout/header.php';
?>
<div class="page-head">
    <div>
        <h1>Mes candidatures</h1>
        <p><?= $nb === 0 ? 'Tu n\'as pas encore postulé.' : $nb . ' candidature' . ($nb > 1 ? 's' : '') . ' · ' . $decisions . ' réponse' . ($decisions > 1 ? 's' : '') . ' reçue' . ($decisions > 1 ? 's' : '') ?></p>
    </div>
    <a class="btn btn-primary btn-icon" href="/"><?= icon('search', 16) ?> Chercher des offres</a>
</div>

<?php if (!$candidatures) : ?>
    <div class="empty">
        <div class="empty-icon"><?= icon('briefcase', 28) ?></div>
        <h2>Ta première candidature t'attend</h2>
        <p>Ouvre une offre, dépose ton CV en PDF et suis ici la réponse de l'entreprise.</p>
        <a class="btn btn-accent" href="/">Voir les offres</a>
    </div>
<?php else : ?>
    <div class="cand-list">
        <?php foreach ($candidatures as $i => $c) : ?>
            <?php
            [$label] = statut_label($c['statut']);
            $etape = etape_candidature($c['statut']);
            $decision = $c['statut'] === 'acceptee' ? 'is-accept' : ($c['statut'] === 'refusee' ? 'is-refuse' : '');
            $texteDecision = $c['statut'] === 'acceptee' ? 'Acceptée' : ($c['statut'] === 'refusee' ? 'Refusée' : 'Décision');
            ?>
            <article class="cand-card" style="--i:<?= (int) $i ?>">
                <div class="cand-top">
                    <?= avatar($c['entreprise']) ?>
                    <div class="grow">
                        <h2><a href="/offre.php?id=<?= (int) $c['id_offre'] ?>"><?= e($c['titre']) ?></a></h2>
                        <div class="text-muted small"><?= e($c['entreprise']) ?> · <?= e($c['lieu']) ?></div>
                    </div>
                    <span class="statut statut-<?= e($c['statut']) ?>"><?= e($label) ?></span>
                </div>

                <ol class="track list-unstyled mb-0" aria-label="Avancement de la candidature">
                    <li class="track-step is-done<?= $etape === 1 ? ' is-current' : '' ?>">Envoyée</li>
                    <li class="track-step<?= $etape >= 2 ? ' is-done' : '' ?><?= $etape === 2 ? ' is-current' : '' ?>">En cours d'examen</li>
                    <li class="track-step<?= $etape === 3 ? ' is-done is-current ' . $decision : '' ?>"><?= e($texteDecision) ?></li>
                </ol>

                <div class="cand-meta">
                    <span>Envoyée le <?= date('d/m/Y', strtotime($c['cree_le'])) ?></span>
                    <a class="link-cv" href="/cv.php?id=<?= (int) $c['id'] ?>" target="_blank" rel="noopener"><?= icon('file', 16) ?> Voir mon CV</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
