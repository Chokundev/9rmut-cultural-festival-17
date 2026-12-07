# เว็บไซต์ ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗

เว็บไซต์หลักสำหรับโครงการสัมมนาเชิงปฏิบัติการเพื่อการพัฒนาเครือข่ายประกันคุณภาพกิจกรรมนักศึกษา ๙ มทร. และกิจกรรม ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗ (“ราชมงคลรวมใจภักดิ์ รักษ์สานศิลป์แผ่นดินสยาม”)

## โครงสร้างระบบ
- **ฝั่งผู้ชม:** PHP 8.0+ เปล่า + PDO/MySQL (`index.php`, `about.php`, `schedule.php`, `contest.php`, `universities.php`, `news.php`, `news-view.php`, `downloads.php`)
- **ฐานข้อมูล:** MySQL / MariaDB ใช้ Table Prefix `rmut17_` เพื่อไม่ให้ซ้ำกับตารางอื่น (`database/schema.sql` + `database/seed.sql`)
- **หลังบ้าน (`admin/`):** เข้าสู่ระบบด้วย Google Account ผ่าน Firebase Authentication + Whitelist อีเมลใน `rmut17_admins`

## การติดตั้งบน XAMPP / เซิร์ฟเวอร์มหาวิทยาลัย

1. **ตั้งค่าฐานข้อมูล**
   - นำเข้า `database/schema.sql` และ `database/seed.sql` ผ่าน phpMyAdmin หรือคำสั่ง MySQL:
     ```bash
     mysql -u root < database/schema.sql
     mysql -u root < database/seed.sql
     ```
2. **ตั้งค่าไฟล์ Config**
   - คัดลอก `config/config.sample.php` เป็น `config/config.php`
   - ระบุข้อมูลเชื่อมต่อ MySQL (`host`, `name`, `user`, `pass`, `prefix`)
3. **ตั้งค่า Firebase Google Sign-In สำหรับผู้ดูแล**
   - สร้างโปรเจกต์ใน [Firebase Console](https://console.firebase.google.com/)
   - เปิดใช้งาน **Authentication → Sign-in method → Google**
   - เพิ่มโดเมนเว็บไซต์ของคุณใน **Authorized domains** (รวมถึง `localhost` / `127.0.0.1`)
   - นำค่า `apiKey`, `authDomain`, `projectId`, `appId` จาก Project Settings มาใส่ใน `config/config.php` ภายใต้ `'firebase'`
   - ตั้ง `'allow_dev_localhost' => false` เมื่อขึ้นเซิร์ฟเวอร์จริง
   - เพิ่มอีเมล Google ของผู้ดูแลในตาราง `rmut17_admins` (หรือผ่านหน้า `admin/admins.php`)
4. **อัปโหลดไฟล์อัตลักษณ์จริง**
   - วางไฟล์พระฉายาลักษณ์ทางการที่ `assets/img/brand/royal-portrait.webp`
   - วางโลโก้และตราทางการลงใน `assets/img/brand/` และอัปเดตพาธตามต้องการ
