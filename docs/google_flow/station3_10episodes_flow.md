# ชุดสคริปต์และ Prompt วิดีโอ 10 ตอน สำหรับ Google Flow (Veo 3) — ฐานที่ 3
# 10-Episode Google Flow (Veo 3) Storyboard & Prompt Pack — Station 3

- **ฐานปฏิบัติการ:** ฐานที่ 3 การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน (LEQS · RBRU × โรงเรียนอมก๋อยวิทยาคม)
- **ลิงก์โปรเจกต์ Google Flow:** `https://flow.google.com/project/c0baa7a9-13d1-458f-9f55-e5c804a7701a`
- **จำนวนตอน:** 10 ตอน × 8 วินาที (ความยาวรวม ~80 วินาที)
- **วิทยากรสลับตอน:**
  - ตอนคี่ (Ep 01, 03, 05, 07, 09): **ผศ.อรรถกร คำฉัตร** — `assets/images/speakers/ghibli_pixar_attakorn.jpg`
  - ตอนคู่ (Ep 02, 04, 06, 08, 10): **ผศ.ดร.ณมนรัก คำฉัตร** — `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **การตั้งค่าแนะนำใน Google Flow:** Frames to Video · Veo 3 · 16:9 Landscape · 8 seconds · Silent/Ambient only (ไม่มีเสียงพูดและไม่มีข้อความบนภาพ เพื่อนำมาผสมเสียงพากย์ไทย)
- **ไฟล์ข้อมูล JSON สำหรับ Automation:** `docs/google_flow/station3_10episodes_flow.json`

---

## ตารางสรุปทั้ง 10 ตอน (Episode Overview)

| ตอน | ไฟล์ปลายทาง | หัวข้อ | วิทยากร | ภาพต้นฉบับ | ความยาว |
| :---: | :--- | :--- | :--- | :--- | :---: |
| **Ep 01** | `station3_ep01.mp4` | เปิดตัวฐานที่ 3: โรงเรือนอัจฉริยะอมก๋อย | ผศ.อรรถกร คำฉัตร | `ghibli_pixar_attakorn.jpg` | 8s |
| **Ep 02** | `station3_ep02.mp4` | เปรียบเทียบระบบรดน้ำ 3 โหมด: Manual, Timer และ Auto | ผศ.ดร.ณมนรัก คำฉัตร | `ghibli_pixar_namonrak.jpg` | 8s |
| **Ep 03** | `station3_ep03.mp4` | ทำไมเกณฑ์จุดเดียวทำให้ปั๊มตัดต่อถี่ (Chattering) | ผศ.อรรถกร คำฉัตร | `ghibli_pixar_attakorn.jpg` | 8s |
| **Ep 04** | `station3_ep04.mp4` | หลักการควบคุมแบบฮิสเทอรีซิส (Hysteresis Deadband) | ผศ.ดร.ณมนรัก คำฉัตร | `ghibli_pixar_namonrak.jpg` | 8s |
| **Ep 05** | `station3_ep05.mp4` | รู้จักวาล์วบอลมอเตอร์ไฟฟ้า BV2012-32 | ผศ.อรรถกร คำฉัตร | `ghibli_pixar_attakorn.jpg` | 8s |
| **Ep 06** | `station3_ep06.mp4` | ลำดับปลอดภัยเปิดวาล์วก่อนปั๊ม (Valve-Before-Pump) | ผศ.ดร.ณมนรัก คำฉัตร | `ghibli_pixar_namonrak.jpg` | 8s |
| **Ep 07** | `station3_ep07.mp4` | คำนวณปริมาณน้ำหยดและเวลาปลอดภัย Max Runtime | ผศ.อรรถกร คำฉัตร | `ghibli_pixar_attakorn.jpg` | 8s |
| **Ep 08** | `station3_ep08.mp4` | ฝึกปฏิบัติขั้น Drills: จำลองตรรกะบนหน้าเว็บ | ผศ.ดร.ณมนรัก คำฉัตร | `ghibli_pixar_namonrak.jpg` | 8s |
| **Ep 09** | `station3_ep09.mp4` | ลงมือจริงขั้น Action: ตั้งกฎบนตู้ HandySense | ผศ.อรรถกร คำฉัตร | `ghibli_pixar_attakorn.jpg` | 8s |
| **Ep 10** | `station3_ep10.mp4` | สรุปฐานที่ 3: โรงเรือนประหยัดน้ำและปลอดภัย | ผศ.ดร.ณมนรัก คำฉัตร | `ghibli_pixar_namonrak.jpg` | 8s |

---

## รายละเอียดสตอรีบอร์ดและ Prompt พร้อมใช้งาน (Ep 01–10)

### Ep 01: เปิดตัวฐานที่ 3: โรงเรือนอัจฉริยะอมก๋อย (`station3_ep01.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **มุมกล้อง:** Slow cinematic dolly-in (medium wide to medium shot) · 8s
- **บทพากย์ภาษาไทย:**
  > "สวัสดีครับน้อง ๆ ยินดีต้อนรับสู่ฐานที่ 3 การควบคุมสภาพแวดล้อมและระบบน้ำอัตโนมัติในโรงเรือนครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, warm morning sunlight filtering into the Omkoi highland smart greenhouse surrounded by misty mountain ridges. Starting from the reference character, the friendly Thai male lecturer smiles warmly and gestures openly toward lush raised lettuce beds as fine overhead misting sprinklers begin to shimmer in golden-orange light. Smooth slow camera dolly-in with shallow depth of field and natural expressive hand movement. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 02: เปรียบเทียบระบบรดน้ำ 3 โหมด: Manual, Timer และ Auto (`station3_ep02.mp4`)
- **วิทยากร:** ผศ.ดร.ณมนรัก คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **มุมกล้อง:** Smooth left-to-right tracking pan · 8s
- **บทพากย์ภาษาไทย:**
  > "ในฐานนี้เราจะเปรียบเทียบการรดน้ำ 3 โหมด ทั้งสั่งเอง ตั้งเวลา และอัตโนมัติตามเซนเซอร์ค่ะ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, bright soft daylight inside the Omkoi highland smart greenhouse. Starting from the reference character, the friendly Thai female lecturer stands beside a clean irrigation demo workbench displaying a manual toggle switch, a mechanical timer dial, and a soil moisture probe inserted in a potted seedling, gesturing smoothly from left to right as each device catches warm amber rim light. Smooth horizontal tracking pan across the workbench with crisp focus. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 03: ทำไมเกณฑ์จุดเดียวทำให้ปั๊มตัดต่อถี่ (Chattering) (`station3_ep03.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **มุมกล้อง:** Gentle push-in with rack focus to pump relay · 8s
- **บทพากย์ภาษาไทย:**
  > "ถ้าตั้งเกณฑ์เปิดปิดจุดเดียว สัญญาณแกว่งจะทำให้ปั๊มน้ำตัดต่อถี่จนมอเตอร์ร้อนและเสียหายได้ครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, slightly dramatic warm amber and cool shadow lighting inside the Omkoi highland smart greenhouse pump bay. Starting from the reference character, the Thai male lecturer leans thoughtfully toward an industrial water pump and electrical contactor relay box whose amber indicator light blinks rapidly on and off, shaking his head gently in caution while pointing at the vibrating pump housing. Smooth slight push-in camera move focusing from his expressive face to the blinking relay. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 04: หลักการควบคุมแบบฮิสเทอรีซิส (Hysteresis Deadband) (`station3_ep04.mp4`)
- **วิทยากร:** ผศ.ดร.ณมนรัก คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **มุมกล้อง:** Smooth gentle arc orbit (medium shot) · 8s
- **บทพากย์ภาษาไทย:**
  > "วิธีแก้คือฮิสเทอรีซิสค่ะ เปิดปั๊มเมื่อความชื้นต่ำกว่า 40 เปอร์เซ็นต์ และปิดเมื่อถึง 70 เปอร์เซ็นต์"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, clean luminous daylight inside the Omkoi highland smart greenhouse. Starting from the reference character, the smiling Thai female lecturer demonstrates a steady range with both hands spaced calmly apart beside a thriving planter bed with a glowing emerald-and-orange soil moisture sensor probe, while a gentle steady mist settles over the soil before calmly stopping. Smooth gentle arc orbit around the lecturer and planter with soft bokeh background. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 05: รู้จักวาล์วบอลมอเตอร์ไฟฟ้า BV2012-32 (`station3_ep05.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **มุมกล้อง:** Slow crane-down to hero close-up of motorized valve · 8s
- **บทพากย์ภาษาไทย:**
  > "นี่คือวาล์วไฟฟ้า BV2012-32 ใช้แบ่งโซนรดน้ำ โดยใช้เวลาหมุนเปิดปิดสนิทราว 5 ถึง 8 วินาทีครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, warm crisp studio-natural light inside the Omkoi highland smart greenhouse pipe manifold area. Starting from the reference character, the Thai male lecturer kneels beside a neatly plumbed blue-and-orange PVC irrigation manifold and points proudly to a compact brass-and-blue motorized electric ball valve as its actuator indicator slowly rotates from closed to open position. Smooth slow crane-down into a detailed close-up of the motorized valve and pipes. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 06: ลำดับปลอดภัยเปิดวาล์วก่อนปั๊ม (Valve-Before-Pump) (`station3_ep06.mp4`)
- **วิทยากร:** ผศ.ดร.ณมนรัก คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **มุมกล้อง:** Smooth lateral tracking shot along water pipe · 8s
- **บทพากย์ภาษาไทย:**
  > "เพื่อป้องกันแรงดันน้ำตีกลับ ต้องเปิดวาล์วไฟฟ้าก่อน 8 วินาที แล้วจึงเปิดปั๊ม และปิดปั๊มก่อนวาล์วค่ะ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, warm afternoon sunlight inside the Omkoi highland smart greenhouse. Starting from the reference character, the Thai female lecturer counts one then two smoothly on her fingers beside a transparent demonstration pipe section: first the motorized ball valve opens cleanly, then smooth pressurized water glides steadily through the clear pipe without turbulence or shock. Smooth lateral tracking shot following the water flow from valve to irrigation line. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 07: คำนวณปริมาณน้ำหยดและเวลาปลอดภัย Max Runtime (`station3_ep07.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **มุมกล้อง:** Low-angle gliding dolly along drip-irrigation row · 8s
- **บทพากย์ภาษาไทย:**
  > "แปลงสลัด 80 ต้น ใช้เวลารดน้ำหยด 6 นาที รวม 16 ลิตร ช่วยประหยัดน้ำและป้องกันรากเน่าครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, sunlit Omkoi highland smart greenhouse with long tidy rows of fresh green lettuce seedlings. Starting from the reference character, the Thai male lecturer crouches gently beside a drip-irrigation line, observing crystal-clear water droplets dripping rhythmically from precision emitters onto dark moist soil at the base of vibrant green leaves. Smooth low-angle gliding dolly shot moving down the lettuce row with glistening sunlit water drops. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 08: ฝึกปฏิบัติขั้น Drills: จำลองตรรกะบนหน้าเว็บ (`station3_ep08.mp4`)
- **วิทยากร:** ผศ.ดร.ณมนรัก คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **มุมกล้อง:** Gentle orbiting medium close-up over tablet · 8s
- **บทพากย์ภาษาไทย:**
  > "ขั้น Drills น้อง ๆ จะได้ฝึกเลื่อนค่าความชื้นจำลองบนหน้าเว็บ เพื่อสังเกตการเปลี่ยนสถานะในช่วง Deadband ค่ะ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, bright airy learning table inside the Omkoi highland smart greenhouse. Starting from the reference character, the Thai female lecturer holds a sleek modern tablet displaying colorful abstract glowing green and orange slider bars (no readable letters), nodding warmly as she glides her finger across a virtual control slider while lush greenhouse plants frame the sunlit glass background. Smooth over-the-shoulder gently orbiting camera movement. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 09: ลงมือจริงขั้น Action: ตั้งกฎบนตู้ HandySense (`station3_ep09.mp4`)
- **วิทยากร:** ผศ.อรรถกร คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_attakorn.jpg`
- **มุมกล้อง:** Smooth pull-back from control cabinet to greenhouse aisle · 8s
- **บทพากย์ภาษาไทย:**
  > "จากนั้นลงมือขั้น Action ตั้งกฎ Auto และ Timer บนตู้ควบคุม HandySense จริง พร้อมตรวจเช็กระบบน้ำครับ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, crisp golden-daylight inside the Omkoi highland smart greenhouse. Starting from the reference character, the Thai male lecturer stands confidently beside an open wall-mounted weatherproof smart farm control cabinet with neatly wired ESP32 HandySense board and glowing green status LEDs; he taps a clean control button and turns with a satisfied smile as sprinklers softly activate across the greenhouse aisle behind him. Smooth pull-back revealing both the control box and active irrigation. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```

---

### Ep 10: สรุปฐานที่ 3: โรงเรือนประหยัดน้ำและปลอดภัย (`station3_ep10.mp4`)
- **วิทยากร:** ผศ.ดร.ณมนรัก คำฉัตร
- **ภาพอ้างอิง (Start Frame):** `assets/images/speakers/ghibli_pixar_namonrak.jpg`
- **มุมกล้อง:** Smooth cinematic crane pull-back (golden hour finale) · 8s
- **บทพากย์ภาษาไทย:**
  > "มาสนุกกับการออกแบบโรงเรือนประหยัดน้ำและปลอดภัย แล้วพบกับพวกเราสองคนที่ฐานที่ 3 นะคะ"
- **Google Flow (Veo 3) Prompt:**
```text
3D Pixar-Ghibli hybrid animated style, cinematic 16:9 widescreen, warm golden-hour sunset rays streaming across the Omkoi highland smart greenhouse with scenic misty northern mountains visible outside the glass. Starting from the reference character, the Thai female lecturer holds a sleek tablet, looks up with a radiant encouraging smile, and waves warmly beside rows of thriving freshly watered seedlings glistening with fine dew droplets. Smooth cinematic crane pull-back bathing the entire smart greenhouse in warm amber light. No on-screen text, no subtitles, no spoken dialogue, gentle natural ambient sound only.
```
