<?php
require_once __DIR__ . '/includes/layout.php';
edoc_bootstrap(true);

$specs = array();
$doctors = array();
if (isset($database) && $database instanceof mysqli && empty($database->connect_error)) {
    $res = $database->query('SELECT id, sname FROM specialties ORDER BY id ASC LIMIT 8');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $specs[] = $row;
        }
    }
    $sql = 'SELECT d.docid, d.docname, d.specialties, s.sname
            FROM doctor d
            LEFT JOIN specialties s ON s.id = d.specialties
            ORDER BY d.docid ASC LIMIT 6';
    $res = $database->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $doctors[] = $row;
        }
    }
}

$img = edoc_prefix() . 'img/brand/hero-clinic.jpg';
edoc_head(edoc_t('brand'));
edoc_public_nav();
echo '<div class="edoc-container">';
echo '<p class="edoc-demo-banner">' . edoc_h(edoc_t('demo_banner')) . '</p>';
echo '<section class="edoc-hero-photo" style="background-image:url(\'' . edoc_h($img) . '\')">';
echo '<div class="edoc-hero-photo-inner">';
echo '<h1>' . edoc_h(edoc_t('hero_title')) . '</h1>';
echo '<p>' . edoc_h(edoc_t('hero_sub')) . '</p>';
echo '<div class="edoc-hero-actions">';
echo '<a class="edoc-btn edoc-btn-primary edoc-btn-lg" href="login.php">' . edoc_h(edoc_t('hero_cta')) . '</a>';
echo '<a class="edoc-btn edoc-btn-ghost edoc-btn-lg" href="#services">' . edoc_h(edoc_t('discover')) . '</a>';
echo '</div></div></section>';

echo '<section class="edoc-section" id="how"><h2>' . edoc_h(edoc_t('how_title')) . '</h2><div class="edoc-steps">';
echo '<div class="edoc-step"><b>1</b><p>' . edoc_h(edoc_t('how_1')) . '</p></div>';
echo '<div class="edoc-step"><b>2</b><p>' . edoc_h(edoc_t('how_2')) . '</p></div>';
echo '<div class="edoc-step"><b>3</b><p>' . edoc_h(edoc_t('how_3')) . '</p></div>';
echo '</div></section>';

echo '<section class="edoc-section" id="services"><h2>' . edoc_h(edoc_t('services_title')) . '</h2><div class="edoc-grid">';
echo '<div class="edoc-card"><h3>' . edoc_h(edoc_t('svc_dir')) . '</h3><p class="edoc-muted">' . edoc_h(edoc_t('nav_specialties')) . '</p></div>';
echo '<div class="edoc-card"><h3>' . edoc_h(edoc_t('svc_book')) . '</h3><p class="edoc-muted">' . edoc_h(edoc_t('book_title')) . '</p></div>';
echo '<div class="edoc-card"><h3>' . edoc_h(edoc_t('ai_f1')) . '</h3><p class="edoc-muted">' . edoc_h(edoc_t('not_diagnosis')) . '</p></div>';
echo '<div class="edoc-card"><h3>' . edoc_h(edoc_t('ai_assist_card')) . '</h3><p class="edoc-muted">' . edoc_h(edoc_t('ai_patient_help')) . '</p></div>';
echo '</div></section>';

echo '<section class="edoc-section" id="specialties"><h2>' . edoc_h(edoc_t('popular_specs')) . '</h2>';
echo '<div class="edoc-grid">';
foreach ($specs as $sp) {
    echo '<a class="edoc-card edoc-card-link" href="specialties.php?q=' . urlencode(edoc_specialty_label((int) $sp['id'], $sp['sname'])) . '">';
    echo edoc_specialty_html((int) $sp['id'], $sp['sname'], 'h3') . '</a>';
}
echo '</div><p style="margin-top:12px"><a href="specialties.php">' . edoc_h(edoc_t('all_56')) . '</a></p></section>';

echo '<section class="edoc-section" id="doctors"><h2>' . edoc_h(edoc_t('suggested_docs')) . '</h2>';
echo '<div class="edoc-grid">';
foreach ($doctors as $doc) {
    echo '<div class="edoc-card"><div class="edoc-doc">' . edoc_avatar_html($doc['docname']);
    echo '<div><h3>' . edoc_h($doc['docname']) . '</h3>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_specialty_label((int) $doc['specialties'], $doc['sname'])) . '</p>';
    echo '<a class="edoc-btn edoc-btn-soft" href="login.php">' . edoc_h(edoc_t('hero_cta')) . '</a>';
    echo '</div></div></div>';
}
echo '</div></section></div>';
edoc_public_footer();
