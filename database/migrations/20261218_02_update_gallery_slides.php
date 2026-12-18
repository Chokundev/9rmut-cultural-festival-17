<?php
/**
 * Migration: 20261218_02_update_gallery_slides
 * แทนที่ภาพประมวลบรรยากาศชุดเก่า (slide-01..06) ด้วยภาพจริงชุดใหม่ 4 ภาพ
 */

return function (PDO $pdo, string $prefix, array $h): void {
    if (!$h['hasTable']('gallery_slides')) {
        return;
    }

    $table = $prefix . 'gallery_slides';

    // ลบภาพสไลด์ชุดเก่าออกทั้งหมด
    $pdo->exec("DELETE FROM `{$table}` WHERE `image_path` LIKE 'assets/img/gallery/slide-0%'");

    $slides = [
        [
            'title'      => 'พิธีรับมอบคฑาวัฒนธรรม',
            'caption'    => 'คณะผู้บริหารและตัวแทนนักศึกษา มทร.พระนคร รับมอบคฑาวัฒนธรรมเจ้าภาพครั้งที่ ๑๗',
            'image_path' => 'assets/img/gallery/gallery-01-handover.webp',
            'sort_order' => 1,
        ],
        [
            'title'      => 'การแสดงศิลปวัฒนธรรมอัญเชิญคฑา',
            'caption'    => 'นาฏศิลป์ไทยอันวิจิตรงดงาม ผสานอัตลักษณ์ความเป็นไทยแห่ง ๙ ราชมงคล',
            'image_path' => 'assets/img/gallery/gallery-02-performance.webp',
            'sort_order' => 2,
        ],
        [
            'title'      => 'การประกวดขับร้องเพลงลูกทุ่ง',
            'caption'    => 'ตัวแทนนักศึกษาจาก ๙ มทร. ประชันเสียงร้องบนเวทีกลางท่ามกลางแสงสีตระการตา',
            'image_path' => 'assets/img/gallery/gallery-03-contest.webp',
            'sort_order' => 3,
        ],
        [
            'title'      => 'พิธีมอบถ้วยพระราชทานและรางวัล',
            'caption'    => 'ความภาคภูมิใจของผู้ชนะการประกวดและคณะผู้บริหารจากมหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง',
            'image_path' => 'assets/img/gallery/gallery-04-awards.webp',
            'sort_order' => 4,
        ],
    ];

    $checkStmt  = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `image_path` = ?");
    $insertStmt = $pdo->prepare(
        "INSERT INTO `{$table}` (`title`, `caption`, `image_path`, `sort_order`, `is_published`) VALUES (?, ?, ?, ?, 1)"
    );

    foreach ($slides as $s) {
        $checkStmt->execute([$s['image_path']]);
        if ((int)$checkStmt->fetchColumn() === 0) {
            $insertStmt->execute([$s['title'], $s['caption'], $s['image_path'], $s['sort_order']]);
        }
    }
};
