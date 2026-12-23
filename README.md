# Smart Office (@StsTak) — ระบบสารบรรณอิเล็กทรอนิกส์

ระบบงานสารบรรณอัจฉริยะสำหรับบริหารจัดการเอกสารภายใน เอกสารรับภายนอก เส้นทางเสนอพิจารณาอนุมัติ แจกจ่าย รับทราบ รายงานทะเบียนคุม และสำรองข้อมูล พัฒนาด้วย **Laravel 10 + Inertia.js + Vue 3 + Tailwind CSS**

## ความสามารถหลัก

- **งานสารบรรณเอกสารภายในและรับภายนอก:** สร้างเอกสาร, แนบไฟล์ PDF/เอกสาร (จัดเก็บใน private storage ผ่าน Policy), ออกเลขหนังสืออัตโนมัติแยกตามประเภทและรีเซ็ตทุกปี พ.ศ.
- **Workflow ครบวงจร:** ร่าง (`draft`) → ธุรการรับเรื่อง (`received`) → เสนอผู้อำนวยการ (`waiting_director`) → อนุมัติ (`approved`) / ตีกลับแก้ไข (`rejected`) → แจกจ่ายบุคลากร (`distributed`) → กดรับทราบเอกสาร พร้อมบันทึก Log ประวัติทุกขั้นตอนและระบบแจ้งเตือน
- **ยกเลิกเอกสาร / ยกเลิกเลขหนังสือ:** บันทึกเหตุผลและข้ามเลขที่ถูกยกเลิกโดยไม่นำกลับมาใช้ซ้ำ
- **แดชบอร์ดและรายงานทะเบียนคุม:** กราฟสถิติรายเดือนแยกประเภท, อันดับหน่วยงาน, กรองรายงานตามช่วงวันที่/กลุ่มงาน/สถานะ, พิมพ์รายงาน และส่งออก CSV (Streaming + UTF-8 BOM)
- **จัดการบุคลากร หน่วยงาน และสิทธิ์การใช้งาน (RBAC):** รองรับ 4 บทบาท (`admin`, `clerk`, `director`, `user`) พร้อมระบบเปิด/ปิดบัญชีและเปลี่ยนรหัสผ่านด้วยตนเอง
- **ระบบสำรองข้อมูล (Backup):** สำรองฐานข้อมูลหรือข้อมูลทั้งหมด (DB + ไฟล์เอกสารใน `storage/app/documents`), ดาวน์โหลด, ลบ และล้างไฟล์สำรองเก่าอัตโนมัติด้วย `spatie/laravel-backup`

## ความต้องการของระบบ

- PHP >= 8.1 (พร้อมส่วนขยาย `pdo_mysql`, `zip`, `mbstring`, `openssl`)
- Composer 2.x
- Node.js >= 18 & npm
- MySQL 5.7+ / MariaDB 10.3+

## การติดตั้งและเริ่มต้นใช้งาน

```bash
# 1. ติดตั้ง Dependencies
composer install
npm install

# 2. ตั้งค่าไฟล์ Environment
cp .env.example .env
php artisan key:generate
```

แก้ไขค่าใน `.env` ให้ตรงกับเครื่องของคุณ:
```env
APP_NAME=smartoffice
APP_URL=http://localhost
DB_DATABASE=smartoffice
DB_USERNAME=root
DB_PASSWORD=
MYSQL_DUMP_BINARY_PATH=E:/xampp/mysql/bin
```

```bash
# 3. รัน Migration และสร้างข้อมูลเริ่มต้น (ถ้าต้องการ)
php artisan migrate

# 4. Build Frontend
npm run build
# หรือโหมดพัฒนา:
npm run dev
```

## การตั้งเวลาสำรองข้อมูลอัตโนมัติ (Scheduler)

ระบบตั้งเวลาใน `app/Console/Kernel.php`:
- `16:00` — รัน `backup:clean` ล้างไฟล์สำรองเก่าตามนโยบายใน `config/backup.php`
- `16:30` — รัน `backup:run --only-db` สำรองฐานข้อมูลประจำวัน

ให้ตั้ง Task Scheduler (Windows) หรือ Cron (Linux) เพื่อเรียก `php artisan schedule:run` ทุก 1 นาที

## การรัน Automated Tests

`phpunit.xml` ตั้งค่าให้ใช้ฐานข้อมูล SQLite `:memory:` แยกต่างหาก จึงไม่กระทบข้อมูลใน MySQL จริง:

```bash
php artisan test
```
