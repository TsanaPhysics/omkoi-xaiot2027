# คู่มือสร้างคลิปวิดีโอด้วย Google Flow (Veo 3 Frame-to-Video) — ฐานที่ 3
# Google Flow (Veo 3) Prompt Guide — Station 3: Greenhouse Environment & Irrigation Control

เอกสารนี้ใช้สำหรับสร้างคลิปวิดีโอแอนิเมชัน 3D Pixar สไตล์สั้น (Intro และ Outro) ผ่าน **Google Flow (Veo 3 — Frame-to-Video)** เพื่อนำมาประกอบเข้ากับวิดีโอแนะนำ **ฐานที่ 3: การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน** โครงการ LEQS · RBRU × โรงเรียนอมก๋อยวิทยาคม

---

## 1. ภาพต้นฉบับที่ต้องอัปโหลด (Source Images to Upload)

อัปโหลดภาพวิทยากรประจำฐานที่ 3 จากโฟลเดอร์ `assets/images/speakers/` เข้าสู่โหมด **Frames to Video** ใน Google Flow:

| คลิปที่สร้าง | วิทยากร | ไฟล์ภาพต้นฉบับ (Start Frame) |
| :--- | :--- | :--- |
| **Intro (`station3_intro.mp4`)** | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Outro (`station3_outro.mp4`)** | ผศ.ดร.ณมนรัก คำฉัตร | `assets/images/speakers/ghibli_pixar_namonrak.jpg` |

---

## 2. การตั้งค่าที่แนะนำใน Google Flow (Recommended Settings)

- **Mode:** Frames to Video (ใช้ภาพวิทยากรเป็น Start Frame)
- **Model:** **Veo 3** (หรือ Veo 3 Fast / Quality ตามสิทธิ์ใช้งาน)
- **Aspect Ratio:** **16:9 Landscape** (แนวนอนเต็มจอ เพื่อให้เข้ากับเฟรมวิดีโอหลัก 1920×1080 / 1280×720)
- **Duration:** **8 seconds**
- **Audio / Dialogue:** **Silent / Subtle ambient greenhouse sound only** (ห้ามมีเสียงพูดหรือบทสนทนาในคลิป เพื่อให้ผสมเสียงพากย์ภาษาไทยจากระบบ Pipeline ได้อย่างคมชัด)
- **On-Screen Text:** ไม่มีข้อความหรือซับไตเติลฝังในภาพ (ระบบจะวางกราฟิกชื่อฐานและซับไตเติลภาษาไทยให้เอง)

---

## 3. ชุดคำสั่งพร้อมคัดลอกใช้งาน (Ready-to-Paste English Veo 3 Prompts)

### คลิปที่ 1: `station3_intro.mp4` (Start Frame: `ghibli_pixar_attakorn.jpg`)

> **แนวคิดฉาก:** วิทยากรชายยิ้มอย่างเป็นมิตรภายในโรงเรือนสมาร์ทฟาร์มสไตล์ 3D Pixar ผายมือชี้ไปยังชุดวาล์วไฟฟ้าและตู้ควบคุมระบบน้ำ ขณะที่หัวพ่นหมอกและระบบน้ำเริ่มทำงานเหนือแปลงผักเขียวชอุ่ม

```text
3D Pixar meets Studio Ghibli animated style, warm cinematic lighting inside a modern highland smart greenhouse. Starting from the reference character, the friendly Thai male lecturer smiles warmly and gently gestures with one hand toward a neat motorized electric ball valve and smart irrigation control box mounted beside lush green vegetable beds. Overhead, shimmering misting sprinklers activate smoothly, releasing fine glowing water droplets that catch the warm orange-amber sunlight over thriving seedlings. Smooth slow camera dolly-in with shallow depth of field, natural subtle head nod and expressive hand movement. Ambient gentle water mist sound only, strictly no spoken dialogue, no lip-sync talking, no text overlay, no watermarks, 16:9 landscape, 8 seconds.
```

---

### คลิปที่ 2: `station3_outro.mp4` (Start Frame: `ghibli_pixar_namonrak.jpg`)

> **แนวคิดฉาก:** วิทยากรหญิงถือแท็บเล็ตตรวจดูต้นกล้าที่ได้รับน้ำอย่างชุ่มชื้นในโรงเรือน ท่ามกลางแสงแดดสีทองอบอุ่น กล้องค่อย ๆ ถอยออกอย่างนุ่มนวลเพื่อปิดฉากอย่างประทับใจ

```text
3D Pixar meets Studio Ghibli animated style, warm golden-hour sunlight streaming through a lush smart greenhouse. Starting from the reference character, the friendly Thai female lecturer holds a sleek tablet, glancing briefly at the screen and then looking up with an encouraging, proud smile at rows of thriving, freshly watered green seedlings glistening with fine water droplets. Soft warm amber sunbeams filter through the greenhouse roof. Smooth cinematic camera pull-back revealing the well-organized smart irrigation pipes and healthy plants. Gentle peaceful ambient greenhouse breeze only, strictly no spoken dialogue, no text overlay, no UI letters on screen, no watermarks, 16:9 landscape, 8 seconds.
```

---

## 4. ตำแหน่งบันทึกไฟล์และการเรนเดอร์วิดีโอใหม่ (Save Paths & Re-Render Command)

เมื่อดาวน์โหลดไฟล์ MP4 จาก Google Flow แล้ว ให้เปลี่ยนชื่อและบันทึกไว้ที่ตำแหน่งต่อไปนี้ (ภายในโฟลเดอร์โปรเจกต์ `/Applications/XAMPP/xamppfiles/htdocs/omkoi-xaiot2027`):

1. **Intro Clip:** `assets/videos/flow_clips/station3_intro.mp4`
2. **Outro Clip:** `assets/videos/flow_clips/station3_outro.mp4`

จากนั้นรันคำสั่งต่อไปนี้ใน Terminal จากรากโปรเจกต์ เพื่อประกอบคลิป Google Flow เข้ากับเสียงพากย์ภาษาไทย สไลด์อินโฟกราฟิก และซับไตเติลอัตโนมัติ:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/omkoi-xaiot2027
python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station3.json
```

ไฟล์ผลลัพธ์ที่จะถูกอัปเดตอัตโนมัติ:
- `assets/videos/station3_preview.mp4` (วิดีโอความยาวประมาณ 60 วินาที)
- `assets/videos/station3_poster.jpg` (ภาพหน้าปกวิดีโอ)
- `assets/videos/station3_preview.srt` (ไฟล์คำบรรยายภาษาไทย)
