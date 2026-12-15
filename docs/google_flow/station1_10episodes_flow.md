# Google Flow (Veo 3) 10-Episode Storyboard & Prompt Pack — ฐานที่ 1 (Station 1)

**หัวข้อ:** ฐานที่ 1: ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน  
**โครงการ:** LEQS · มหาวิทยาลัยราชภัฏรำไพพรรณี (RBRU) × โรงเรียนอมก๋อยวิทยาคม  
**Google Flow Project:** <https://flow.google.com/project/c0baa7a9-13d1-458f-9f55-e5c804a7701a>  
**วิทยากรประจำฐาน:**
- **ผศ.อรรถกร คำฉัตร** (`assets/images/speakers/ghibli_pixar_attakorn.jpg`) — ตอนที่ 1, 3, 5, 7, 9
- **ผศ.ดร.ชีวะ ทัศนา** (`assets/images/speakers/ghibli_pixar_chewa.jpg`) — ตอนที่ 2, 4, 6, 8, 10

**การตั้งค่ามาตรฐานสำหรับ Google Flow (Veo 3 Frame-to-Video):**
- **Mode:** Frames to Video (ใช้ภาพวิทยากรเป็น First Frame)
- **Model:** Veo 3 Quality (หรือ Veo 3 Fast)
- **Aspect Ratio:** `16:9` (Landscape 1920×1080)
- **Duration:** `8 seconds` ต่อตอน (รวม 10 ตอน = ~80 วินาที)
- **Audio:** Silent / Natural Ambient Only (ห้ามมีเสียงพูดหรือตัวอักษรในภาพ เพื่อนำมาผสมเสียงพากย์ไทย)
- **ไฟล์ JSON อ้างอิง:** `docs/google_flow/station1_10episodes_flow.json`

---

## ตารางภาพรวมทั้ง 10 ตอน (Episode Overview)

| ตอน | ไฟล์ปลายทาง | หัวข้อ (ไทย) | วิทยากร | ภาพต้นแบบ (Reference Image) |
| :---: | :--- | :--- | :--- | :--- |
| **Ep 01** | `station1_ep01.mp4` | ยินดีต้อนรับสู่ฐานที่ 1: สมาร์ทฟาร์มในโรงเรือน | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Ep 02** | `station1_ep02.mp4` | โครงสร้าง 3 ภาคหลักของระบบสมาร์ทฟาร์ม | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |
| **Ep 03** | `station1_ep03.mp4` | ภาคตรวจวัดสัญญาณ: เซนเซอร์อากาศ ดิน และแสง | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Ep 04** | `station1_ep04.mp4` | สมองกล ESP32 HandySense และถ่านนาฬิกา RTC | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |
| **Ep 05** | `station1_ep05.mp4` | ภาคอุปกรณ์ทำงาน: ปั๊มน้ำและบอลวาล์วมอเตอร์ BV2012-32 | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Ep 06** | `station1_ep06.mp4` | การแยกวงจร DC 5V และแมกเนติกคอนแทคเตอร์ AC 220V | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |
| **Ep 07** | `station1_ep07.mp4` | กฎเหล็กความปลอดภัยไฟฟ้า AC 220V ในโรงเรือน | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Ep 08** | `station1_ep08.mp4` | ปฏิบัติการ PPP+P: ตรวจเช็กระบบเดิม 12 รายการ | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |
| **Ep 09** | `station1_ep09.mp4` | วัดแรงดันถ่าน CR1220 ด้วยมัลติมิเตอร์และบันทึกผล | ผศ.อรรถกร คำฉัตร | `assets/images/speakers/ghibli_pixar_attakorn.jpg` |
| **Ep 10** | `station1_ep10.mp4` | สรุปฐานที่ 1 พร้อมก้าวสู่ฐานที่ 2 GLOBE | ผศ.ดร.ชีวะ ทัศนา | `assets/images/speakers/ghibli_pixar_chewa.jpg` |

---

## รายละเอียดสตอรี่บอร์ดและ Veo 3 Prompts (Ep 01–10)

### Episode 01 — ยินดีต้อนรับสู่ฐานที่ 1: สมาร์ทฟาร์มในโรงเรือน (`station1_ep01.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **Reference Image:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Camera:** Slow cinematic push-in (medium-wide to medium) · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "สวัสดีครับน้อง ๆ อมก๋อยวิทยาคม ยินดีต้อนรับสู่ฐานที่ 1 ระบบสมาร์ทฟาร์มและความปลอดภัยไฟฟ้าครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Warm morning sunlight streams through translucent greenhouse panels in the misty Omkoi highlands of northern Thailand. Standing beside lush green seedlings and a neat wall-mounted smart farm control box, the smiling instructor waves warmly at the camera and opens his palm toward the thriving greenhouse interior. Soft golden dust motes float in the air with shallow depth of field. Smooth slow push-in camera movement from medium-wide to medium shot. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 02 — โครงสร้าง 3 ภาคหลักของระบบสมาร์ทฟาร์ม (`station1_ep02.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **Reference Image:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Camera:** Smooth horizontal tracking pan left-to-right · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ระบบสมาร์ทฟาร์มประกอบด้วย 3 ภาคหลักครับ คือภาคเซนเซอร์ ภาคประมวลผล และภาคอุปกรณ์ทำงานครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai physics instructor in the reference image, cinematic 16:9 widescreen. Bright natural daylight inside the Omkoi highland smart greenhouse with raised planting benches. The friendly instructor holds up three fingers with an enthusiastic smile, then smoothly gestures across a workbench displaying a soil moisture sensor, a compact microcontroller board, and a shiny motorized water valve arranged in a clean three-step row. Crisp natural lighting and soft emerald bokeh background. Smooth horizontal tracking pan left-to-right across the three hardware modules. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 03 — ภาคตรวจวัดสัญญาณ: เซนเซอร์อากาศ ดิน และแสง (`station1_ep03.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **Reference Image:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Camera:** Gentle jib-down glide to close-medium shot · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ภาคเซนเซอร์ทำหน้าที่แปลงอุณหภูมิ ความชื้นดิน และความเข้มแสง เป็นสัญญาณไฟฟ้าส่งเข้าสู่ระบบครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai engineering instructor in the reference image, cinematic 16:9 widescreen. Inside the sunlit Omkoi greenhouse beside rich dark planting soil and young coffee saplings, the instructor kneels slightly and gently inserts a clean metallic soil moisture probe into the moist soil while nodding approvingly, with an air temperature-humidity sensor and light sensor mounted neatly on a white stake nearby. Soft dappled sunlight filters through green leaves. Smooth gentle jib-down camera glide settling into a clear close-medium shot. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 04 — สมองกล ESP32 HandySense และถ่านนาฬิกา RTC (`station1_ep04.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **Reference Image:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Camera:** Slow orbital arc right-to-left · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ภาคประมวลผลใช้บอร์ด ESP32 HandySense ที่มี Wi-Fi และถ่านนาฬิกา CR1220 รักษาเวลาแม้ไฟดับครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Warm laboratory-corner lighting inside the smart greenhouse workshop table. The smiling instructor carefully holds an open weatherproof housing containing a green ESP32 HandySense circuit board with a softly glowing emerald status LED and points gently near a shiny silver coin-cell RTC battery seated in its holder. Clean blurred greenhouse greenery behind him. Smooth slow orbital arc right-to-left focusing on the board and instructor's expression. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 05 — ภาคอุปกรณ์ทำงาน: ปั๊มน้ำและบอลวาล์วมอเตอร์ BV2012-32 (`station1_ep05.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **Reference Image:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Camera:** Smooth dolly-right reveal · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ภาคอุปกรณ์ทำงานใช้ไฟ 220 โวลต์ ขับปั๊มน้ำแรงดันสูงและบอลวาล์วมอเตอร์จ่ายน้ำทั่วโรงเรือนครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Bright afternoon light inside the Omkoi highland greenhouse irrigation zone. Standing beside a tidy blue PVC pipe manifold, a compact water pump, and a blue motorized electric ball valve actuator, the instructor smiles and gestures toward the pipe line as fine shimmering water mist gently activates over green vegetable beds in the background. Crisp cinematic lighting with sparkling water droplets. Smooth dolly-right reveal from the valve manifold to the misted plant rows. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 06 — การแยกวงจร DC 5V และแมกเนติกคอนแทคเตอร์ AC 220V (`station1_ep06.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **Reference Image:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Camera:** Steady slow push-in on demonstration panel · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "เราแยกวงจรไฟตรง 5 โวลต์ออกจากไฟบ้าน 220 โวลต์ ผ่านรีเลย์และแมกเนติกคอนแทคเตอร์รับกระแสออกตัวครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Clean indoor greenhouse engineering station with soft balanced studio-like daylight. The instructor stands beside a neatly wired open demonstration panel (power clearly disconnected) showing a low-voltage green microcontroller section on the left separated cleanly from an industrial magnetic contactor and main circuit breaker on the right, tracing the clean separation barrier with his hand without touching exposed terminals. Smooth steady push-in highlighting the organized electrical layout. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 07 — กฎเหล็กความปลอดภัยไฟฟ้า AC 220V ในโรงเรือน (`station1_ep07.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **Reference Image:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Camera:** Smooth tilt-up to medium safety shot · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ก่อนเปิดตู้ต้องสวมรองเท้าหุ้มส้น สับเบรกเกอร์ลง เช็กไฟให้เป็นศูนย์ และใช้กล่องกันน้ำ IP65 ครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Bright greenhouse corridor with elevated waterproof gray IP65 electrical enclosures mounted high above the floor on dry steel posts with neat conduits. Wearing sturdy closed-toe safety shoes, the attentive instructor deliberately flips a main circuit breaker switch firmly downward to the off position, then holds up an insulated voltage tester screwdriver with a calm reassuring nod. Crisp natural lighting. Smooth tilt-up and gentle push-in emphasizing safety discipline. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 08 — ปฏิบัติการ PPP+P: ตรวจเช็กระบบเดิม 12 รายการ (`station1_ep08.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **Reference Image:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Camera:** Gentle 15-degree arc framing instructor and students · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ช่วงปฏิบัติการ น้อง ๆ จะจับคู่ตรวจเช็กอุปกรณ์ระบบ HandySense เดิมของโรงเรียนให้ครบ 12 รายการครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Warm morning light inside the Omkoi Wittayakhom school greenhouse where two friendly Thai high school students in neat casual workshop attire stand attentively beside a smart farm station. The instructor smiles warmly, holds a clipboard, and points gently toward the closed waterproof control cabinet and sensor wiring while guiding the students through a step-by-step visual inspection. Smooth gentle arc shot circling slightly to frame the instructor and eager students. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 09 — วัดแรงดันถ่าน CR1220 ด้วยมัลติมิเตอร์และบันทึกผล (`station1_ep09.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **Reference Image:** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **Camera:** Subtle dolly-in on multimeter bench work · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "ลองใช้มัลติมิเตอร์วัดแรงดันถ่านนาฬิกา CR1220 ให้ได้ตั้งแต่ 2.8 โวลต์ขึ้นไป แล้วบันทึกผลลงระบบครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Soft bright daylight over a wooden greenhouse lab workbench. The smiling instructor carefully touches the red and black insulated test probes of a yellow digital multimeter to a small silver coin-cell battery resting on an anti-static mat, looks up with a satisfied thumbs-up smile, while a clean tablet lies ready beside the workbench. Shallow depth of field with warm green greenhouse plants behind. Smooth subtle dolly-in toward the multimeter measurement and instructor's smile. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Episode 10 — สรุปฐานที่ 1 พร้อมก้าวสู่ฐานที่ 2 GLOBE (`station1_ep10.mp4`)
- **วิทยากร:** ผศ.ดร.ชีวะ ทัศนา
- **Reference Image:** `assets/images/speakers/ghibli_pixar_chewa.jpg`
- **Camera:** Smooth sweeping dolly-out reveal · **Duration:** 8s
- **เสียงพากย์ไทย (Voiceover):**  
  > "พื้นฐานฮาร์ดแวร์และความปลอดภัยพร้อมแล้ว ไปลุยฐานที่ 2 วัดสิ่งแวดล้อมตามแนวทาง GLOBE กันเลยครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style matching the male Thai instructor in the reference image, cinematic 16:9 widescreen. Golden-hour sunlight bathes the lush Omkoi highland coffee and vegetable greenhouse with misty northern Thai mountain peaks glowing softly beyond the open doorway. The smiling instructor gives an encouraging thumbs-up and gestures warmly toward the sunlit outdoor highland horizon, inviting students onward to the next station. Smooth sweeping dolly-out camera movement revealing thriving green rows and warm cinematic lens flare. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```
