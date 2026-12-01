<?php

function edoc_ai_board()
{
    $role = isset($_SESSION['usertype']) ? $_SESSION['usertype'] : '';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_patient_help')) . ' ' . edoc_h(edoc_t('not_diagnosis')) . '</p>';
    echo '<div class="edoc-grid">';
    echo '<div class="edoc-card">';
    echo '<span class="edoc-badge edoc-badge-live">' . edoc_h(edoc_t('ai_live')) . '</span>';
    echo '<h3>' . edoc_h(edoc_t('ai_f1')) . '</h3>';
    if ($role === 'p') {
        echo '<a class="edoc-btn edoc-btn-primary" href="book.php?step=1">' . edoc_h(edoc_t('ai_cta')) . '</a>';
    }
    echo '</div>';
    echo '<div class="edoc-card">';
    echo '<span class="edoc-badge edoc-badge-live">' . edoc_h(edoc_t('ai_live')) . '</span>';
    echo '<h3>' . edoc_h(edoc_t('ai_assist_card')) . '</h3>';
    echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_patient_help')) . '</p>';
    echo '</div>';
    if ($role === 'a' || $role === 'd') {
        echo '<div class="edoc-card">';
        echo '<span class="edoc-badge edoc-badge-live">' . edoc_h(edoc_t('ai_f5')) . '</span>';
        echo '<h3>' . edoc_h(edoc_t('ai_f5')) . '</h3>';
        echo '<p class="edoc-muted">' . edoc_h(edoc_t('ai_shadow_help')) . '</p>';
        if ($role === 'a') {
            echo '<a class="edoc-btn edoc-btn-soft" href="ai-features.php">' . edoc_h(edoc_t('ai_features')) . '</a>';
        }
        echo '</div>';
    }
    echo '</div>';
}
