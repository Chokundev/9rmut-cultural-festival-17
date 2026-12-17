<?php
/**
 * ตัวอย่างไฟล์ตั้งค่า — คัดลอกเป็น config/config.php แล้วแก้ไขค่าตามสภาพแวดล้อมจริง
 * ห้าม commit ไฟล์ config/config.php ที่มีรหัสผ่านขึ้น Git
 */

return [
    'app' => [
        // ระบุ URL พื้นฐานโดยไม่มี / ต่อท้าย (เช่น 'http://localhost/9rmut-cultural-festival-17' หรือ '' เมื่ออยู่ที่ root domain)
        'base_url' => '',
        'timezone' => 'Asia/Bangkok',
        'debug'    => false,
        'qr_pretty_url' => true,
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'rmut17_cultural_festival',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
        'prefix'  => 'rmut17_',
    ],

    'firebase' => [
        // นำค่ามาจาก Firebase Console -> Project settings -> Your apps (Web app)
        'api_key'             => '',
        'auth_domain'         => '',
        'project_id'          => '',
        'app_id'              => '',
        // เปิดโหมดเข้าสู่ระบบจำลองบน localhost เมื่อยังไม่ได้ตั้งค่า api_key ด้านบน (ปิดเป็น false บนเซิร์ฟเวอร์จริงเสมอ)
        'allow_dev_localhost' => true,
    ],

    'upload' => [
        'max_bytes' => 10 * 1024 * 1024, // 10 MB
    ],
];
