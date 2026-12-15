# คู่มือสร้างคลิปแอนิเมชัน 3D Pixar ด้วย Google Flow (Veo 3) — ฐานที่ 4: GLOBE xAIoT

เอกสารนี้รวบรวมภาพต้นแบบ ค่าตั้งต้น และพรอมต์ภาษาอังกฤษสำหรับสร้างคลิปวิดีโอแอนิเมชัน 3D Pixar แบบ **Frame-to-Video** บน **Google Flow (Veo 3)** เพื่อนำมาสวมเข้ากับวิดีโอแนะนำฐานที่ 4 (**GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์**) ของโครงการ LEQS · RBRU × โรงเรียนอมก๋อยวิทยาคม

---

## 1. ภาพต้นแบบสำหรับอัปโหลด (Source Reference Images)

เลือกอัปโหลดภาพวิทยากรประจำฐานที่ 4 เป็น **Start Frame** ในโหมด **Frames to Video** ของ Google Flow:

| คลิปเป้าหมาย | วิทยากร | ไฟล์ภาพต้นแบบในโปรเจกต์ |
| :--- | :--- | :--- |
| `station4_intro.mp4` | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |
| `station4_outro.mp4` | ผศ.ดร.จิรภัทร จันทมาลี | `assets/images/speakers/ghibli_pixar_jirapat.jpg` |

---

## 2. ค่าตั้งต้นที่แนะนำใน Google Flow (Recommended Settings)

- **Mode:** Frames to Video (ใช้ภาพวิทยากรเป็น Start Frame)
- **Model:** **Veo 3** (เลือก Veo 3 Quality เพื่อความคมชัดของแสงและใบหน้า หรือ Veo 3 Fast เพื่อทดสอบอย่างรวดเร็ว)
- **Aspect Ratio:** **16:9 Landscape** (รองรับการสเกลเป็น Full HD `1920x1080` แบบเต็มเฟรม)
- **Duration:** **8 seconds** (ระบบตัดต่อจะปรับความเร็ว/วนเนียนให้เข้ากับเสียงบรรยายภาษาไทย ~10 วินาทีโดยอัตโนมัติ)
- **Audio / Sound:** **Silent หรือ Ambient เท่านั้น** (ห้ามมีเสียงพูดหรือเสียงดนตรีดัง เพื่อให้เสียงพากย์ภาษาไทยและดนตรีประกอบจากไปป์ไลน์มิกซ์ได้คมชัด)
- **Text Overlay:** **No text / No subtitles** (แถบชื่อวิทยากรและคำบรรยายภาษาไทยจะถูกซ้อนโดยอัตโนมัติจากสคริปต์เรนเดอร์)

---

## 3. พรอมต์พร้อมคัดลอกใช้งาน (Ready-to-Paste Veo 3 Prompts)

### คลิปที่ 1: `station4_intro.mp4` (ฉากเปิด — ผศ.ดร.ชีวะ ทัศนา)
- **Start Frame:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Save As:** `assets/videos/flow_clips/station4_intro.mp4`

```text
3D Pixar and Studio Ghibli semi-realistic animated character matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing inside a bright, modern highland smart greenhouse laboratory with lush green crops and soft sunlit glass walls. Subtle translucent holographic purple-violet and emerald glowing sensor charts, live temperature curves, and floating IoT data nodes gently orbit beside him in mid-air. He smiles warmly at the camera and makes an inviting, friendly presentation gesture toward the floating sensor data hologram. Smooth cinematic slight push-in camera motion, shallow depth of field, soft volumetric daylight with subtle violet tech rim lighting, 60fps fluid character animation, natural blinking and subtle breathing. Ambient quiet greenhouse atmosphere only, strictly no spoken dialogue, no lip-sync talking, no readable text or watermarks.
```

---

### คลิปที่ 2: `station4_outro.mp4` (ฉากปิด — ผศ.ดร.จิรภัทร จันทมาลี)
- **Start Frame:** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **Save As:** `assets/videos/flow_clips/station4_outro.mp4`

```text
3D Pixar and Studio Ghibli semi-realistic animated character matching the exact face, hair, and outfit of the female professor in the reference image, standing in a modern smart agriculture greenhouse lab at golden hour. She holds a sleek modern digital tablet displaying clean abstract glowing farm analytics graphs and leaf-health indicators emitting a soft purple and emerald ambient glow onto her hands. She looks up toward the camera with a warm, inspiring smile and gives a gentle encouraging nod. Smooth slow cinematic dolly-out camera movement revealing lush highland greenery and subtle glowing IoT sensor nodes in the softly blurred background, rich Pixar-style subsurface scattering, warm natural lighting accented with soft purple-emerald bokeh. Silent or very gentle ambient nature sound only, strictly no spoken dialogue, no text overlay, no watermarks.
```

---

## 4. ตำแหน่งบันทึกไฟล์และคำสั่งเรนเดอร์ใหม่ (Save Paths & Re-Render)

1. ดาวน์โหลดไฟล์ MP4 ทั้ง 2 คลิปจาก Google Flow และวางไว้ที่ตำแหน่งต่อไปนี้อย่างถูกต้อง:
   - `assets/videos/flow_clips/station4_intro.mp4`
   - `assets/videos/flow_clips/station4_outro.mp4`

2. เปิด Terminal ที่โฟลเดอร์โปรเจกต์ `/Applications/XAMPP/xamppfiles/htdocs/omkoi-xaiot2027` แล้วรันคำสั่งเรนเดอร์เฉพาะฐานที่ 4:

```bash
python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station4.json
```

หรือหากต้องการเรนเดอร์ใหม่พร้อมกันทั้ง 4 ฐาน ให้รัน:

```bash
bash scripts/video_pipeline/rebuild_all.sh
```

ระบบจะตรวจพบคลิปใน `assets/videos/flow_clips/` โดยอัตโนมัติ และอัปเดตไฟล์ `assets/videos/station4_preview.mp4`, `assets/videos/station4_poster.jpg` และ `assets/videos/station4_preview.srt` พร้อมเสียงพากย์ภาษาไทยและซับไตเติลให้ทันที
