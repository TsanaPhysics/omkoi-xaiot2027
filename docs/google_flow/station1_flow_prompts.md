# Google Flow (Veo 3) Video Prompts — ฐานที่ 1 (Station 1)

**หัวข้อ:** ฐานที่ 1: ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน  
**โครงการ:** LEQS · มหาวิทยาลัยราชภัฏรำไพพรรณี (RBRU) × โรงเรียนอมก๋อยวิทยาคม  
**วิทยากรประจำฐาน:** ผศ.อรรถกร คำฉัตร และ ผศ.ดร.ชีวะ ทัศนา

คู่มือนี้ใช้สำหรับสร้างคลิปวิดีโอแอนิเมชัน 3D สไตล์ Pixar ด้วย **Google Flow (Veo 3 Frame-to-Video)** เพื่อนำมาประกอบเข้ากับระบบเรนเดอร์วิดีโออัตโนมัติ (`render_station_video.py`) โดยคลิปทั้งสองจะถูกใช้เป็นฉากเปิด (**Intro**) และฉากปิด (**Outro**) ร่วมกับเสียงบรรยายภาษาไทยที่ผสมทับในขั้นตอนประกอบวิดีโอ

---

## 1. ภาพต้นแบบที่ต้องอัปโหลด (Source Reference Images)

| คลิป (Clip Slot) | วิทยากร (Speaker) | ไฟล์ภาพต้นแบบ (Source Image Path) |
| :--- | :--- | :--- |
| **Intro** (`station1_intro.mp4`) | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Outro** (`station1_outro.mp4`) | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |

---

## 2. การตั้งค่าที่แนะนำใน Google Flow (Recommended Settings)

- **Mode:** Frames to Video (ใช้ภาพต้นแบบเป็น First Frame)
- **Model:** Veo 3 — Quality (หรือ Veo 3 Fast สำหรับทดสอบรอบแรก)
- **Aspect Ratio:** `16:9` (Landscape / Widescreen 1920×1080)
- **Duration:** `8 seconds`
- **Audio:** **Silent / Ambient greenhouse sounds only** (ห้ามมีเสียงพูดหรือเสียงดนตรีดัง เพื่อให้เสียงพากย์ภาษาไทยจากระบบ TTS ผสมทับได้อย่างคมชัด)
- **Text Overlay:** **None** (ห้ามสร้างตัวอักษรในภาพ เพราะระบบจะวางหัวข้อและคำบรรยายภาษาไทยทับในขั้นตอนเรนเดอร์)

---

## 3. Ready-to-Paste English Veo 3 Prompts

### Clip 1: Intro — `station1_intro.mp4`
- **Upload First Frame:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Save Downloaded Video To:** `assets/videos/flow_clips/station1_intro.mp4`

```text
3D Pixar and Studio Ghibli semi-realistic animated style, warm sunlit interior of a modern highland agricultural greenhouse in northern Thailand. Starting from the character in the reference image, the friendly male Thai engineering instructor smiles warmly at the camera, gives a welcoming hand wave, and smoothly gestures toward a neat waterproof IP65 smart farm electrical control cabinet mounted on a greenhouse post featuring an ESP32 HandySense board, glowing green status LEDs, and sensor cables beside lush green seedlings. Soft cinematic morning sunlight streaming through translucent greenhouse panels, gentle floating dust motes, subtle shallow depth of field, smooth slow push-in camera motion, expressive natural eye blink and hand movement, silent ambient greenhouse breeze only, no spoken dialogue, no lip-sync talking, no text, no subtitles, no watermark, 16:9 widescreen, 4K Pixar rendering quality.
```

---

### Clip 2: Outro — `station1_outro.mp4`
- **Upload First Frame:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Save Downloaded Video To:** `assets/videos/flow_clips/station1_outro.mp4`

```text
3D Pixar and Studio Ghibli semi-realistic animated style, vibrant highland coffee and vegetable greenhouse bathed in warm golden-hour sunlight with misty mountain silhouettes visible outside. Starting from the character in the reference image, the friendly male Thai physics and xAIoT instructor smiles proudly and gives an encouraging thumbs-up gesture toward the viewer, standing beside healthy green coffee saplings and clean smart farm sensor lines. Smooth gentle dolly-out camera movement revealing the thriving smart greenhouse rows, soft bokeh lighting, natural subtle head nod and warm expression, quiet ambient nature sound only, no spoken dialogue, no text overlay, no logos, no watermark, 16:9 widescreen, 4K Pixar rendering quality.
```

---

## 4. ตำแหน่งจัดเก็บไฟล์และคำสั่งเรนเดอร์ใหม่ (Save Paths & Re-Render Command)

1. ดาวน์โหลดไฟล์ MP4 จาก Google Flow และบันทึกไว้ที่ตำแหน่งต่อไปนี้ให้ตรงชื่อเป๊ะ:
   - `assets/videos/flow_clips/station1_intro.mp4`
   - `assets/videos/flow_clips/station1_outro.mp4`

2. รันคำสั่งต่อไปนี้จากโฟลเดอร์หลักของโปรเจกต์ (`/Applications/XAMPP/xamppfiles/htdocs/omkoi-xaiot2027`) เพื่อประกอบวิดีโอฐานที่ 1 ใหม่พร้อมคลิปจาก Google Flow, เสียงพากย์ไทย, ภาพโปสเตอร์ และไฟล์ซับไตเติล `.srt`:

```bash
python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station1.json
```

3. ไฟล์ผลลัพธ์ที่จะถูกอัปเดตอัตโนมัติ:
   - `assets/videos/station1_preview.mp4`
   - `assets/videos/station1_poster.jpg`
   - `assets/videos/station1_preview.srt`
