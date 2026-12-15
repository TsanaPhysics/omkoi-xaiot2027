# Google Flow (Veo 3) Prompts — Station 2: การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE

คู่มือการสร้างคลิปวิดีโอ Intro และ Outro สำหรับ **ฐานที่ 2: การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ** ด้วย **Google Flow (Veo 3 — Frame-to-Video)** เพื่อนำมาประกอบเข้ากับวิดีโอสรุปบทเรียนของโครงการ LEQS · RBRU × โรงเรียนอมก๋อยวิทยาคม

---

## 1. ภาพต้นฉบับสำหรับอัปโหลด (Source Images)

อัปโหลดภาพวิทยากรประจำฐานที่ 2 เป็น **Start Frame** ในโหมด **Frames to Video** ของ Google Flow:

| คลิป (Clip) | วิทยากร (Speaker) | ไฟล์ภาพต้นฉบับ (Exact Path) |
| :--- | :--- | :--- |
| **Intro** (`station2_intro.mp4`) | ผศ.ดร.ณมนรัก คำฉัตร | `assets/images/speakers/ghibli_pixar_namonrak.jpg` |
| **Outro** (`station2_outro.mp4`) | ผศ.ดร.จิรภัทร จันทมาลี | `assets/images/speakers/ghibli_pixar_jirapat.jpg` |

---

## 2. การตั้งค่า Google Flow ที่แนะนำ (Recommended Settings)

- **Mode:** `Frames to Video` (อัปโหลดภาพวิทยากรเป็น Start Frame)
- **Model:** `Veo 3` (หรือ `Veo 3 Fast` สำหรับทดสอบรอบแรก)
- **Aspect Ratio:** `16:9` (Landscape)
- **Duration:** `8 seconds`
- **Audio:** **Silent / Natural ambient sound only** (ปิดเสียงพูดในคลิป เพื่อให้เสียงพากย์ภาษาไทยจากระบบ TTS ผสมเสียงได้อย่างคมชัด ไม่มีเสียงพูดซ้อน)
- **Text / Subtitles:** ห้ามมีข้อความ โลโก้ หรือซับไตเติลฝังในคลิป

---

## 3. Ready-to-Paste English Veo 3 Prompts

### Clip 1: `station2_intro.mp4` (Intro — ผศ.ดร.ณมนรัก คำฉัตร)

- **Upload Start Frame:** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **Save Output As:** `assets/videos/flow_clips/station2_intro.mp4`

```text
3D Pixar meets Studio Ghibli animation style, faithful to the character design and outfit in the reference image. A misty early morning on the lush Omkoi mountain highlands in northern Thailand, soft golden sunrise breaking through cool blue mountain fog and pine trees, a tidy school greenhouse and white Stevenson weather shelter visible softly in the background. The female Thai professor smiles warmly at the camera while gently holding a sleek digital environmental weather and soil sensor probe in one hand and a GLOBE field observation clipboard in the other. A light mountain breeze softly moves her hair and nearby green leaves, subtle floating morning dew particles in the sunbeams. Smooth, gentle cinematic push-in camera motion, shallow depth of field, warm natural lighting. Silent ambient highland morning breeze only, no spoken dialogue, no lip-sync talking, no text overlays, no watermarks.
```

### Clip 2: `station2_outro.mp4` (Outro — ผศ.ดร.จิรภัทร จันทมาลี)

- **Upload Start Frame:** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **Save Output As:** `assets/videos/flow_clips/station2_outro.mp4`

```text
3D Pixar meets Studio Ghibli animation style, faithful to the character design and outfit in the reference image. Bright, crisp afternoon on the Omkoi highland school campus with a clear blue sky, fluffy white cumulus clouds, and rolling green mountains in the distance. The female Thai professor looks up thoughtfully at the clear highland sky and clouds, then turns back with an inspiring, encouraging smile, gesturing warmly with an open hand toward the outdoor GLOBE environmental weather station and nearby smart greenhouse. Gentle sunlight, soft sky-blue atmospheric highlights, subtle breeze swaying the grass and foliage. Smooth cinematic dolly-out camera movement revealing the scenic highland learning station. Soft ambient wind only, no spoken dialogue, no lip-sync talking, no text overlays, no captions, no watermarks.
```

---

## 4. ตำแหน่งบันทึกไฟล์และคำสั่งเรนเดอร์ซ้ำ (Save Paths & Re-render Command)

1. บันทึกไฟล์วิดีโอที่ดาวน์โหลดจาก Google Flow ลงในโฟลเดอร์ `assets/videos/flow_clips/` ตามชื่อไฟล์ที่กำหนดอย่างเคร่งครัด:
   - `assets/videos/flow_clips/station2_intro.mp4`
   - `assets/videos/flow_clips/station2_outro.mp4`
2. เมื่อวางไฟล์ครบแล้ว ให้รันคำสั่งต่อไปนี้จากโฟลเดอร์รากของโปรเจกต์ (`/Applications/XAMPP/xamppfiles/htdocs/omkoi-xaiot2027`) เพื่อเรนเดอร์วิดีโอฐานที่ 2 ใหม่พร้อมคลิปจาก Google Flow:

```bash
python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station2.json
```

ระบบจะตรวจพบคลิปใน `flow_slots` อัตโนมัติ และสร้างไฟล์ผลลัพธ์ใหม่ที่:
- `assets/videos/station2_preview.mp4`
- `assets/videos/station2_poster.jpg`
- `assets/videos/station2_preview.srt`
