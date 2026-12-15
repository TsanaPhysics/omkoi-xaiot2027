# Google Flow (Veo 3) Drop-In Clips Directory

โฟลเดอร์นี้ (`assets/videos/flow_clips/`) ใช้สำหรับวางคลิปวิดีโอแอนิเมชัน 3D Pixar ที่สร้างจาก **Google Flow (Veo 3 Frame-to-Video)** เพื่อแทนที่ฉากเปิด (`intro`) และฉากปิด (`outro`) ของแต่ละฐานการเรียนรู้โดยอัตโนมัติ

เมื่อไฟล์คลิปถูกวางตามชื่อที่กำหนดด้านล่าง ระบบเรนเดอร์ `render_station_video.py` จะตรวจจับไฟล์โดยอัตโนมัติ ปรับขนาดเป็น `1920×1080 @ 30fps`, ปิดเสียงรบกวนเดิมของคลิป, ซ้อนแถบชื่อวิทยากร (Lower-Third Badge) และคำบรรยายภาษาไทย พร้อมผสมเสียงพากย์ภาษาไทยและดนตรีบรรเลงอย่างกลมกลืน

---

## รายชื่อไฟล์คลิปที่รองรับ (Exact Filenames)

| ฐานการเรียนรู้ | คลิปเปิด (Intro Slot) | คลิปปิด (Outro Slot) | คู่มือ Prompt สำหรับ Google Flow |
| :--- | :--- | :--- | :--- |
| **ฐานที่ 1** สมาร์ทฟาร์มในโรงเรือน | `station1_intro.mp4` | `station1_outro.mp4` | `docs/google_flow/station1_flow_prompts.md` |
| **ฐานที่ 2** ตรวจวัดสิ่งแวดล้อม GLOBE | `station2_intro.mp4` | `station2_outro.mp4` | `docs/google_flow/station2_flow_prompts.md` |
| **ฐานที่ 3** การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน | `station3_intro.mp4` | `station3_outro.mp4` | `docs/google_flow/station3_flow_prompts.md` |
| **ฐานที่ 4** GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและ AI | `station4_intro.mp4` | `station4_outro.mp4` | `docs/google_flow/station4_flow_prompts.md` |

> **หมายเหตุ:** หากยังไม่มีคลิปในช่องใด ระบบจะเรนเดอร์ฉาก Motion Graphics พร้อมภาพวิทยากร 3D Pixar แบบ Ken Burns Zoom อัตโนมัติโดยไม่เกิดข้อผิดพลาด

---

## การตั้งค่าที่แนะนำใน Google Flow (Veo 3)

- **Mode:** Frames to Video (อัปโหลดภาพวิทยากรจาก `assets/images/speakers/ghibli_pixar_*.jpg`)
- **Aspect Ratio:** `16:9` (Landscape)
- **Duration:** `8 seconds` (ระบบจะวน/ปรับจังหวะให้พอดีกับเสียงพากย์ ~10 วินาทีโดยอัตโนมัติ)
- **Audio / Text:** ไม่ใส่เสียงพูดและไม่ใส่ข้อความบนภาพ (Silent / Ambient only, No text overlay) เพื่อให้คำบรรยายและเสียงพากย์ภาษาไทยคมชัดที่สุด

---

## วิธีเรนเดอร์วิดีโอใหม่ทั้งหมดในคำสั่งเดียว

เปิด Terminal ในโฟลเดอร์โปรเจกต์ แล้วรัน:

```bash
bash scripts/video_pipeline/rebuild_all.sh
```

หรือเรนเดอร์เฉพาะฐานที่ต้องการ เช่น ฐานที่ 1:

```bash
python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station1.json
```

ผลลัพธ์จะถูกบันทึกไว้ที่:
- `assets/videos/station{1..4}_preview.mp4` (H.264 1080p 30fps, AAC 128k, `+faststart`)
- `assets/videos/station{1..4}_poster.jpg` (ภาพปกความละเอียด 1920×1080)
- `assets/videos/station{1..4}_preview.srt` (คำบรรยายภาษาไทยซิงก์เวลาตรงกับวิดีโอ)
