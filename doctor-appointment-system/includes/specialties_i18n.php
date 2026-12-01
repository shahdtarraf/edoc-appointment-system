<?php

function edoc_specialty_ar_map()
{
    static $map = null;
    if (is_array($map)) {
        return $map;
    }
    $map = array(
        1 => 'طب الطوارئ والحوادث',
        2 => 'الحساسية',
        3 => 'التخدير',
        4 => 'أمراض الدم البيولوجية',
        5 => 'أمراض القلب',
        6 => 'الطب النفسي للأطفال',
        7 => 'الأحياء السريرية',
        8 => 'الكيمياء السريرية',
        9 => 'الفسيولوجيا العصبية السريرية',
        10 => 'الأشعة السريرية',
        11 => 'جراحة الأسنان والفم والوجه والفكين',
        12 => 'الأمراض الجلدية والتناسلية',
        13 => 'الأمراض الجلدية',
        14 => 'الغدد الصماء',
        15 => 'جراحة الجهاز الهضمي',
        16 => 'أمراض الجهاز الهضمي',
        17 => 'أمراض الدم العامة',
        18 => 'طب الأسرة',
        19 => 'الجراحة العامة',
        20 => 'طب المسنين',
        21 => 'المناعة',
        22 => 'الأمراض المعدية',
        23 => 'الطب الباطني',
        24 => 'طب المختبرات',
        25 => 'جراحة الوجه والفكين',
        26 => 'الأحياء الدقيقة',
        27 => 'أمراض الكلى',
        28 => 'الطب النفسي العصبي',
        29 => 'طب الأعصاب',
        30 => 'جراحة الأعصاب',
        31 => 'الطب النووي',
        32 => 'النساء والتوليد',
        33 => 'الطب المهني',
        34 => 'طب العيون',
        35 => 'جراحة العظام',
        36 => 'الأنف والأذن والحنجرة',
        37 => 'جراحة الأطفال',
        38 => 'طب الأطفال',
        39 => 'علم الأمراض',
        40 => 'علم الأدوية',
        41 => 'الطب الطبيعي وإعادة التأهيل',
        42 => 'الجراحة التجميلية',
        43 => 'طب القدم',
        44 => 'جراحة القدم',
        45 => 'الطب النفسي',
        46 => 'الصحة العامة والطب الوقائي',
        47 => 'الأشعة',
        48 => 'العلاج الإشعاعي',
        49 => 'أمراض الجهاز التنفسي',
        50 => 'أمراض الروماتيزم',
        51 => 'طب الفم والأسنان',
        52 => 'جراحة الصدر',
        53 => 'طب المناطق الحارة',
        54 => 'المسالك البولية',
        55 => 'جراحة الأوعية الدموية',
        56 => 'الأمراض التناسلية',
    );
    return $map;
}

function edoc_specialty_ar_name($id, $english = '')
{
    $id = (int) $id;
    $map = edoc_specialty_ar_map();
    if (isset($map[$id]) && $map[$id] !== '') {
        return $map[$id];
    }
    $english = trim((string) $english);
    return $english;
}

function edoc_specialty_label($id, $english = '')
{
    $id = (int) $id;
    $ar = edoc_specialty_ar_name($id, $english);
    $en = trim((string) $english);
    if (function_exists('edoc_lang') && edoc_lang() === 'en') {
        return $en !== '' ? $en : $ar;
    }
    return $ar !== '' ? $ar : $en;
}

function edoc_specialty_alt_label($id, $english = '')
{
    $id = (int) $id;
    $ar = edoc_specialty_ar_name($id, '');
    $en = trim((string) $english);
    if (function_exists('edoc_lang') && edoc_lang() === 'en') {
        return ($ar !== '' && $ar !== $en) ? $ar : '';
    }
    return ($en !== '' && $en !== $ar) ? $en : '';
}

function edoc_specialty_html($id, $english = '', $tag = 'h3')
{
    $id = (int) $id;
    $primary = edoc_specialty_label($id, $english);
    $alt = edoc_specialty_alt_label($id, $english);
    $html = '<' . $tag . ' class="edoc-spec-name">' . edoc_h($primary) . '</' . $tag . '>';
    if ($alt !== '') {
        $html .= '<p class="edoc-muted edoc-spec-alt">' . edoc_h($alt) . '</p>';
    }
    return $html;
}

function edoc_specialty_ids_matching($q)
{
    $q = trim((string) $q);
    if ($q === '') {
        return array();
    }
    $ids = array();
    foreach (edoc_specialty_ar_map() as $id => $ar) {
        if (function_exists('mb_stripos')) {
            $hit = mb_stripos($ar, $q, 0, 'UTF-8') !== false;
        } else {
            $hit = stripos($ar, $q) !== false;
        }
        if ($hit) {
            $ids[] = (int) $id;
        }
    }
    return $ids;
}

function edoc_specialties_search_filter($q)
{
    $q = trim((string) $q);
    if ($q === '') {
        return array('sql' => '', 'types' => '', 'params' => array());
    }
    $like = '%' . $q . '%';
    $ids = edoc_specialty_ids_matching($q);
    if (!$ids) {
        return array('sql' => 's.sname LIKE ?', 'types' => 's', 'params' => array($like));
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    return array(
        'sql' => '(s.sname LIKE ? OR s.id IN (' . $ph . '))',
        'types' => 's' . str_repeat('i', count($ids)),
        'params' => array_merge(array($like), $ids),
    );
}
