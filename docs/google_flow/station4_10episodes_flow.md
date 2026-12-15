# บทและชุดพรอมต์ Google Flow (Veo 3) 10 ตอน — ฐานที่ 4: GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์

- **โครงการ Google Flow เป้าหมาย:** `https://flow.google.com/project/c0baa7a9-13d1-458f-9f55-e5c804a7701a`
- **ฐานปฏิบัติการ:** ฐานที่ 4 — GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์ (LEQS · RBRU × โรงเรียนอมก๋อยวิทยาคม)
- **ความยาวรวม:** 10 ตอน × 8 วินาที (~80 วินาที)
- **วิทยากรประจำฐาน:**
  - **ผศ.ดร.ชีวะ ทัศนา** (`assets/images/speakers/ghibli_pixar_chewa.jpg`) — ตอนที่ 1, 3, 5, 7, 9
  - **ผศ.ดร.จิรภัทร จันทมาลี** (`assets/images/speakers/ghibli_pixar_jirapat.jpg`) — ตอนที่ 2, 4, 6, 8, 10
- **ค่าตั้งต้น Google Flow ที่แนะนำ:** โหมด **Frames to Video** · โมเดล **Veo 3** · อัตราส่วน **16:9 Landscape** · ความยาว **8s** · เสียง **Silent / Gentle Ambient Only** (เพื่อมิกซ์เสียงพากย์ภาษาไทยแยกทีหลัง)
- **ไฟล์ข้อมูล JSON สำหรับสคริปต์อัตโนมัติ:** `docs/google_flow/station4_10episodes_flow.json`

---

## ตารางภาพรวม 10 ตอน (Storyboard Overview)

| ตอน | ไฟล์เป้าหมาย | ชื่อตอน | วิทยากร | มุมกล้อง |
| :---: | :--- | :--- | :--- | :--- |
| 01 | `station4_ep01.mp4` | เปิดโลกฐานที่ 4: GLOBE xAIoT | ผศ.ดร.ชีวะ ทัศนา | Slow cinematic push-in dolly |
| 02 | `station4_ep02.mp4` | ต้นทางข้อมูล: เซนเซอร์วัดสภาพแวดล้อมโรงเรือน | ผศ.ดร.จิรภัทร จันทมาลี | Smooth slow arc-right tracking shot |
| 03 | `station4_ep03.mp4` | บอร์ด ESP32 ส่งแพ็กเกจ JSON และ API Key | ผศ.ดร.ชีวะ ทัศนา | Medium close-up gentle tilt-up and push-in |
| 04 | `station4_ep04.mp4` | รับข้อมูลผ่าน API และจัดเก็บลงฐานข้อมูล MySQL | ผศ.ดร.จิรภัทร จันทมาลี | Smooth lateral slide-left |
| 05 | `station4_ep05.mp4` | แดชบอร์ดเรียลไทม์ ค่า VPD และกราฟแนวโน้ม | ผศ.ดร.ชีวะ ทัศนา | Subtle smooth orbit-left |
| 06 | `station4_ep06.mp4` | ปัญญาประดิษฐ์ที่อธิบายเหตุผลได้ (xAIoT) | ผศ.ดร.จิรภัทร จันทมาลี | Smooth slow push-in medium shot |
| 07 | `station4_ep07.mp4` | ระวังปัญหา Garbage In, Garbage Out หน้างานจริง | ผศ.ดร.ชีวะ ทัศนา | Steady subtle push-in focus shift |
| 08 | `station4_ep08.mp4` | หลักความปลอดภัย Human-in-the-Loop และ Safety Guard | ผศ.ดร.จิรภัทร จันทมาลี | Smooth slow pan-right |
| 09 | `station4_ep09.mp4` | ออกแบบโครงงานกลุ่มตามกรอบ PC 5P 1C และ 5B | ผศ.ดร.ชีวะ ทัศนา | Slow crane-down with gentle arc-left |
| 10 | `station4_ep10.mp4` | ก้าวสู่นักนวัตกรรมเกษตรอัจฉริยะอมก๋อย | ผศ.ดร.จิรภัทร จันทมาลี | Smooth cinematic slow dolly-out reveal |

---

## รายละเอียดบทพากย์และพรอมต์ Google Flow รายตอน (Ep 01–10)

### ตอนที่ 01: เปิดโลกฐานที่ 4: GLOBE xAIoT (`station4_ep01.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > ยินดีต้อนรับสู่ฐานที่ 4 เราจะเปลี่ยนข้อมูลเซนเซอร์ในโรงเรือน สู่แดชบอร์ดและผู้ช่วย AI กันครับ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing inside the sunlit highland smart greenhouse xAIoT lab at Omkoi Wittayakhom School surrounded by lush potted crops and misty mountain views through glass walls. Soft translucent purple-violet and emerald glowing holographic sensor waves float gracefully beside him. He smiles warmly toward the camera and opens his hand in an inviting welcome gesture toward the glowing data stream. Warm morning golden sunlight mixed with subtle violet rim lighting, rich subsurface scattering, shallow depth of field. Smooth cinematic slow push-in dolly shot. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 02: ต้นทางข้อมูล: เซนเซอร์วัดสภาพแวดล้อมโรงเรือน (`station4_ep02.mp4`)
- **วิทยากร:** ผศ.ดร.จิรภัทร จันทมาลี
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > ขั้นตอนแรก เซนเซอร์จะตรวจวัดอุณหภูมิ ความชื้นอากาศ ความชื้นดิน และความเข้มแสงตลอดเวลาค่ะ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, hair, and outfit of the female professor in the reference image, crouching slightly beside a raised vegetable bed inside a bright Omkoi highland smart greenhouse. She gently points toward gleaming soil moisture probes and microclimate sensors nestled among dewy green leaves as tiny luminous emerald and violet light particles rise gently from the soil and foliage to represent live environmental sensing. Soft diffused daylight through greenhouse polycarbonate panels, vibrant botanical textures, warm atmospheric depth. Smooth slow arc-right tracking shot around the professor and sensors. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 03: บอร์ด ESP32 ส่งแพ็กเกจ JSON และ API Key (`station4_ep03.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > บอร์ด ESP32 จะจัดรูปข้อมูลเป็น JSON พร้อมรหัส API Key ส่งผ่านไวไฟอย่างปลอดภัยครับ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing at a clean wooden workbench in the Omkoi xAIoT laboratory. He holds up a compact ESP32 microcontroller board with tiny glowing status LEDs as streams of luminous violet-purple geometric data cubes and shimmering golden shield-like pulses drift upward from the board toward a sleek Wi-Fi router on the shelf. Warm laboratory pendant lighting contrasted with soft purple electronic glow, crisp Pixar tactile detail. Smooth medium close-up tilt-up and gentle push-in camera motion. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 04: รับข้อมูลผ่าน API และจัดเก็บลงฐานข้อมูล MySQL (`station4_ep04.mp4`)
- **วิทยากร:** ผศ.ดร.จิรภัทร จันทมาลี
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > ข้อมูลจะวิ่งผ่าน Smart Farm API เข้าจัดเก็บอย่างเป็นระเบียบในฐานข้อมูลแบบเรียลไทม์ค่ะ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, hair, and outfit of the female professor in the reference image, standing beside a modern glass-walled xAIoT server corner inside the Omkoi smart farm lab. Floating translucent violet and cyan light ribbons flow smoothly into neat stacked crystalline database cylinders hovering gently in mid-air while she nods with satisfaction and traces the flowing data pipeline with a graceful hand motion. Soft cool-purple and warm natural window lighting, painterly Ghibli background softness with Pixar 3D polish. Smooth horizontal lateral slide-left camera movement. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 05: แดชบอร์ดเรียลไทม์ ค่า VPD และกราฟแนวโน้ม (`station4_ep05.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > เมื่อข้อมูลขึ้นแดชบอร์ด เราจะเห็นกราฟแนวโน้มและค่าความชื้นสัมพัทธ์ VPD ได้ทันทีครับ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing in front of a large sleek glowing wall display inside the Omkoi xAIoT smart greenhouse control room showing abstract smooth violet, emerald, and cyan rising trend curves and circular gauge rings without any letters or numbers. He gestures enthusiastically toward the undulating light curves with an expressive, encouraging smile while soft holographic reflections shimmer on his glasses. Balanced daylight and futuristic violet-emerald ambient glow, shallow depth of field. Smooth subtle orbit-left camera move. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 06: ปัญญาประดิษฐ์ที่อธิบายเหตุผลได้ (xAIoT) (`station4_ep06.mp4`)
- **วิทยากร:** ผศ.ดร.จิรภัทร จันทมาลี
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > AI จะช่วยวิเคราะห์แนวโน้ม พยากรณ์ความเสี่ยงโรคพืช และอธิบายเหตุผลประกอบคำแนะนำค่ะ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, hair, and outfit of the female professor in the reference image, standing inside the sunlit Omkoi smart greenhouse lab examining a healthy green highland crop leaf. Beside the leaf floats a delicate glowing purple-violet neural constellation hologram gently linking luminous leaf-health icons and soft amber caution pulses, visualizing explainable AI reasoning. She smiles thoughtfully and gestures between the real leaf and the glowing neural web. Warm golden-hour greenhouse sunlight with soft violet bokeh and airy Ghibli atmosphere. Smooth slow push-in medium shot. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 07: ระวังปัญหา Garbage In, Garbage Out หน้างานจริง (`station4_ep07.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > หากสายเซนเซอร์หลุดหรืออ่านค่าผิดพลาด AI ที่ไม่ตรวจสอบอาจสั่งเปิดปั๊มน้ำท่วมโรงเรือนได้ครับ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing inside the Omkoi highland greenhouse beside an irrigation pipe and sensor cable. He holds up a slightly unplugged soil sensor wire with a gentle, alert teaching expression while a soft amber holographic warning ripple flickers beside a shut-off water valve in the background, illustrating why faulty sensor input must be caught before watering. Crisp natural daylight, expressive Pixar facial acting, realistic greenhouse textures. Smooth slight handheld-style steady push-in toward the sensor cable and professor. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 08: หลักความปลอดภัย Human-in-the-Loop และ Safety Guard (`station4_ep08.mp4`)
- **วิทยากร:** ผศ.ดร.จิรภัทร จันทมาลี
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > เราจึงใช้หลัก Human-in-the-Loop ให้มนุษย์ตรวจสอบควบคู่ระบบ Safety Guard เสมอค่ะ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, hair, and outfit of the female professor in the reference image, standing calmly beside a neat smart farm control panel with a visible red emergency stop button and soft green safety status LED inside the Omkoi greenhouse. She holds a sleek tablet emitting a gentle purple-emerald glow, checks the greenhouse misting line visually, and taps a glowing green confirmation icon on the screen with a confident, reassuring smile. Warm afternoon sunlight streaming through glass panes, crisp industrial-botanical contrast. Smooth slow pan-right from the safety panel to the professor. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 09: ออกแบบโครงงานกลุ่มตามกรอบ PC 5P 1C และ 5B (`station4_ep09.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > ท้ายฐาน น้อง ๆ จะได้ออกแบบโครงงานสมาร์ทฟาร์มตามกรอบ 5P 1C เพื่อแก้ปัญหาจริงของโรงเรียนครับ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, glasses, hair, and outfit of the male professor in the reference image, standing at a bright collaborative studio table inside the Omkoi xAIoT learning lab with miniature 3D greenhouse models, ESP32 sensor kits, and clean sketch blueprints without readable words spread across the table. Above the miniature greenhouse float five softly glowing violet and emerald stepping-stone light orbs representing the 5P project stages. He leans forward slightly with an inspiring coaching smile and gestures warmly over the prototype. Bright airy daylight, warm wood tones, magical Ghibli-Pixar charm. Smooth slow crane-down and slight arc-left shot. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### ตอนที่ 10: ก้าวสู่นักนวัตกรรมเกษตรอัจฉริยะอมก๋อย (`station4_ep10.mp4`)
- **วิทยากร:** ผศ.ดร.จิรภัทร จันทมาลี
- **ภาพต้นแบบ (Start Frame):** `assets/images/speakers/ghibli_pixar_jirapat.jpg`
- **บทพากย์ภาษาไทย (~8s):**
  > มาใช้ข้อมูลและ AI อย่างชาญฉลาดและปลอดภัย เพื่อพัฒนาแปลงเกษตรโรงเรียนอมก๋อยไปด้วยกันนะคะ
- **Google Flow (Veo 3) Prompt:**
```text
Cinematic 16:9 3D Pixar-Ghibli hybrid animation matching the exact face, hair, and outfit of the female professor in the reference image, standing near the open glass doorway of the Omkoi highland smart greenhouse at golden hour with mist-kissed green mountains glowing softly behind her. She holds a sleek digital tablet displaying clean abstract glowing purple and emerald farm analytics waves, looks directly at the camera with an inspiring, proud smile, and gives a gentle encouraging nod. Soft volumetric sunset rays, floating dust motes, rich purple-emerald bokeh accents, heartfelt Studio Ghibli warmth blended with Pixar 3D realism. Smooth cinematic slow dolly-out reveal. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```
