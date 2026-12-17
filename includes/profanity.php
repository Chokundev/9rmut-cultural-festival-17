<?php
/**
 * ตัวกรองคำไม่สุภาพภาษาไทยและภาษาอังกฤษสำหรับบอร์ดและบันทึกมิตรภาพ
 */

function profanity_list(): array
{
    return [
        // ภาษาไทย (คำหยาบ/คำด่า/สแปมทั่วไป)
        'ควย', 'เหี้ย', 'สัตว์', 'สัส', 'เชี่ย', 'เย็ด', 'หี', 'แตด', 'มึง', 'กู',
        'อีดอก', 'อีเหี้ย', 'ไอ้เหี้ย', 'ไอ้สัส', 'ไอ้ควาย', 'ระยำ', 'จัญไร', 'ชาติหมา',
        'หน้าหี', 'พ่อมึง', 'แม่มึง', 'สถุล', 'ส้นตีน', 'ชิบหาย', 'ฉิบหาย',
        // ภาษาอังกฤษ
        'fuck', 'shit', 'bitch', 'asshole', 'bastard', 'dick', 'pussy', 'cunt',
        'whore', 'slut', 'motherfucker', 'nigger', 'faggot', 'retard',
    ];
}

function normalize_profanity_text(string $text): string
{
    // ลบ zero-width characters และลดช่องว่างซ้ำ
    $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text) ?? $text;
    return mb_strtolower($clean, 'UTF-8');
}

function contains_profanity(string $text): bool
{
    $norm = normalize_profanity_text($text);
    if ($norm === '') {
        return false;
    }

    foreach (profanity_list() as $word) {
        if (preg_match('/^[a-z0-9]+$/i', $word)) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $norm)) {
                return true;
            }
        } else {
            if (mb_strpos($norm, $word, 0, 'UTF-8') !== false) {
                return true;
            }
        }
    }
    return false;
}

function censor_profanity(string $text, string $mask = '***'): string
{
    $result = $text;
    foreach (profanity_list() as $word) {
        if (preg_match('/^[a-z0-9]+$/i', $word)) {
            $result = preg_replace('/\b' . preg_quote($word, '/') . '\b/iu', $mask, $result) ?? $result;
        } else {
            $result = str_ireplace($word, $mask, $result);
        }
    }
    return $result;
}

function validate_clean_text(string $text, int $maxLength = 400): array
{
    $trimmed = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if ($trimmed === '') {
        return ['ok' => false, 'text' => '', 'error' => 'กรุณากรอกข้อความ'];
    }
    if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
        return ['ok' => false, 'text' => $trimmed, 'error' => 'ข้อความยาวเกิน ' . $maxLength . ' ตัวอักษร'];
    }
    if (contains_profanity($trimmed)) {
        return ['ok' => false, 'text' => $trimmed, 'error' => 'ข้อความมีคำที่ไม่เหมาะสม กรุณาแก้ไขก่อนส่ง'];
    }
    return ['ok' => true, 'text' => $trimmed, 'error' => ''];
}
