# คู่มือการใช้งาน API สำหรับระบบนายหน้า (Broker API Documentation)

เอกสารนี้อธิบายการทำงานของ **Main System API** (`/api/rental_bridge_api.php`) ซึ่งเป็นช่องทางให้ระบบนายหน้า (Broker) สามารถดึงข้อมูลเครื่อง ส่งคำสั่งเช่า และควบคุมเครื่องในเว็บหลัก (cusmo84.online) ได้โดยอัตโนมัติ

## หลักการทำงานของระบบนายหน้า (Broker Architecture)
ระบบนายหน้าทำงานแบบ **Proxy Pattern** โดยมีขั้นตอนดังนี้:
1. ลูกค้าของนายหน้า สมัครสมาชิกและเติมเงิน บน **เว็บของนายหน้าเอง** โดยที่ฐานข้อมูลจะถูกแยกเก็บไว้ในโฟลเดอร์ `/broker/data/users.json`
2. ระบบแบ็คเอนด์ของนายหน้า (`/broker/api/local_api.php`) จะดึงข้อมูลเครื่องจากเว็บหลักมาแสดง พร้อมกับ **บวกราคาเพิ่ม** ตามที่นายหน้าตั้งค่าไว้
3. เมื่อลูกค้ากดเช่า ระบบแบ็คเอนด์ของนายหน้าจะ หักพ้อยท์ในระบบตัวเอง แล้วนำออเดอร์นั้นไปยิง API สั่งเช่าบนเว็บหลัก โดยใช้ **บัญชีหลักของนายหน้า** บนเว็บหลัก
4. การเปิดเครื่อง ปิดเครื่อง หรือรีสตาร์ท จะถูกทำผ่าน API proxy ไปยังเว็บหลักเช่นเดียวกัน

---

## ข้อมูลโครงสร้าง API หลัก (Main System API)

**Endpoint:** `https://cusmo84.online/api/rental_bridge_api.php`
**Method:** `POST`
**Content-Type:** `application/x-www-form-urlencoded`

### 1. การยืนยันตัวตน (Authentication)
ต้องใช้ระบบ Token-based authentication สำหรับทุก API (ยกเว้น login)

**Action:** `login`
**Parameters:**
- `action` = `login`
- `username` = ชื่อผู้ใช้ของนายหน้าบนเว็บหลัก
- `password` = รหัสผ่านของนายหน้าบนเว็บหลัก
- `shop_id` = รหัสร้านบนเว็บหลักที่นายหน้าต้องการเชื่อมต่อ

**Response ตัวอย่าง:**
```json
{
  "status": "success",
  "auth_token": "abc123def456..."
}
```
*หมายเหตุ: จำเป็นต้องเก็บ `auth_token` นี้ไว้ส่งในทุก Request หลังจากนี้*

---

### 2. ดูข้อมูลเครื่องในร้าน (Get Machines)
ใช้เพื่อให้หน้าร้านนายหน้าดึงข้อมูลเครื่องมาแสดงผล

**Action:** `get_machines`
**Parameters:**
- `action` = `get_machines`
- `shop_id` = รหัสร้านบนเว็บหลัก
- `auth_token` = (Optional) Token ไม่จำเป็นต้องใส่หากร้านนี้เปิดเป็นสาธารณะ

**Response ตัวอย่าง:**
```json
{
  "status": "success",
  "machines": [
    {
      "device_id": "M_001",
      "name": "PC-01",
      "status": "available",
      "pricing": {
        "hourly": 20,
        "daily": 200,
        "monthly": 3000
      }
    }
  ]
}
```

---

### 3. คำสั่งเช่าเครื่อง (Rent Machine)
ใช้สำหรับสั่งเช่าเครื่องบนระบบหลัก (ระบบหลักจะหักพ้อยท์จากบัญชีของนายหน้า)

**Action:** `rent`
**Parameters:**
- `action` = `rent`
- `auth_token` = Token ของนายหน้าที่ล็อกอินบนเว็บหลัก
- `shop_id` = รหัสร้านที่ต้องการเช่า
- `device_id` = รหัสเครื่องบนเว็บหลัก (เช่น `M_001`)
- `duration_type` = ประเภทการเช่า (`hour`, `day`, `month`)
- `duration_value` = จำนวน (เช่น 1, 3, 5)
- `payment_method` = ประเภทการจ่ายเงิน (ปกติใช้ `points`)

**Response ตัวอย่าง:**
```json
{
  "status": "success",
  "message": "Rental successful",
  "end_time": "2024-01-01 12:00:00"
}
```

---

### 4. ตรวจสอบเครื่องที่กำลังเช่าอยู่ (My Rentals)
ใช้เพื่อดูว่าบัญชีของนายหน้ากำลังเช่าเครื่องอะไรอยู่บ้างบนระบบหลัก ก่อนจะถูกนำไปกรอง (Filter) ให้ตรงกับผู้ใช้แต่ละคนบนเว็บนายหน้า

**Action:** `my_rentals`
**Parameters:**
- `action` = `my_rentals`
- `auth_token` = Token ของนายหน้า
- `shop_id` = รหัสร้าน

---

### 5. ควบคุมสถานะเครื่อง (Control State)
เปิด (Power On), รีสตาร์ท (Restart), หรือปิดเครื่อง (Shutdown)

**Action:** `control_state`
**Parameters:**
- `action` = `control_state`
- `auth_token` = Token ของนายหน้า
- `shop_id` = รหัสร้าน
- `device_id` = รหัสเครื่องที่ต้องการควบคุม
- `state` = คำสั่งที่ต้องการส่ง ได้แก่ `POWER ON`, `SHUTDOWN`, `RESTART`

**Response ตัวอย่าง:**
```json
{
  "status": "success",
  "message": "Command SHUTDOWN sent to device"
}
```

---

## ไฟล์ที่เกี่ยวข้องกับระบบนายหน้า (Broker Implementation)
ไฟล์ทั้งหมดของระบบนายหน้าถูกแยกไว้ใน `/broker/` อย่างสมบูรณ์:
- `broker/admin.php`: หน้าตั้งค่าระบบนายหน้า (กำหนด Username เว็บหลัก, รหัสร้าน, และตั้งราคาบวกเพิ่ม)
- `broker/index.php`: หน้าเข้าสู่ระบบ/สมัครสมาชิก **สำหรับลูกค้าของนายหน้า**
- `broker/dashboard.php`: หน้าเลือกเครื่องและสั่งเช่า **สำหรับลูกค้าของนายหน้า**
- `broker/lib/main_api.php`: ไฟล์คลาสตัวกลางที่ทำงานเบื้องหลัง คอยคุกเข่าต่อติดกับ Main System API ตามตัวอย่างด้านบน
- `broker/data/`: ไฟล์ฐานข้อมูล JSON ที่เก็บข้อมูลเฉพาะของระบบแฟรนไชส์นายหน้านี้ 

ด้วยโครงสร้างนี้ ระบบหลักของ `cusmo84.online` จะไม่มีทางเกิดปัญหา หรือกระทบกระเทือนจากการอัพเดต/ปรับแต่งในฝั่งของ `broker/` อย่างแน่นอน
