const faqEntries = [
  {
    keywords: ["ฐาน", "กี่ฐาน", "สถานี"],
    answer:
      "กิจกรรมแบ่งเป็น 4 ฐาน ได้แก่\n1) ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน\n2) การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ\n3) การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน\n4) GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์",
    href: "../index.html#stations",
    link: "ดูรายละเอียดฐานกิจกรรม",
  },
  {
    keywords: ["วิทยากร", "อาจารย์", "ผู้สอน", "ทีม"],
    answer:
      "ทีมวิทยากรจากหน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) คณะวิทยาศาสตร์และเทคโนโลยี มหาวิทยาลัยราชภัฏรำไพพรรณี:\n• ฐานที่ 1: ผศ.อรรถกร คำฉัตร, ผศ.ดร.ชีวะ ทัศนา\n• ฐานที่ 2: ผศ.ดร.ณมนรัก คำฉัตร, ผศ.ดร.จิรภัทร จันทมาลี\n• ฐานที่ 3: ผศ.อรรถกร คำฉัตร, ผศ.ดร.ณมนรัก คำฉัตร\n• ฐานที่ 4: ผศ.ดร.ชีวะ ทัศนา, ผศ.ดร.จิรภัทร จันทมาลี",
    href: "assembly.html#stations-guide",
    link: "ดูรายละเอียดวิทยากรประจำฐาน",
  },
  {
    keywords: ["วันไหน", "ที่ไหน", "สถานที่", "กำหนดการ", "เวลา", "วันที่"],
    answer:
      "จัดอบรมวันที่ 31 มกราคม พ.ศ. 2570 ณ ห้องศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่ 50310 (นักเรียนเป้าหมาย 40 คน แบ่ง 2 กลุ่ม ๆ ละ 20 คน)",
    href: "../index.html#schedule",
    link: "ดูกำหนดการอบรม",
  },
  {
    keywords: ["ติดต่อ", "ผู้ประสานงาน", "โทร", "ผอ", "ผู้อำนวยการ", "โรงเรียน"],
    answer:
      "โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่ 50310\nผู้อำนวยการ: นายทัณฑธร อินทะวงศ์\nผู้ประสานงานโครงการ: ว่าที่ร้อยตรีหญิง กันตนา ธรรมวรรณ์ โทร. 08 5107 2019",
    href: "../index.html#school",
    link: "ดูข้อมูลโรงเรียนอมก๋อยวิทยาคม",
  },
  {
    keywords: ["แดชบอร์ด", "ข้อมูล", "กราฟ"],
    answer: "แดชบอร์ดตัวอย่างแสดงอุณหภูมิ ความชื้นอากาศ ความชื้นดิน และกราฟย้อนหลัง ขณะนี้เป็นข้อมูลจำลอง ยังไม่ได้เชื่อมเซนเซอร์จริง",
    href: "../index.html#dashboard",
    link: "เปิดแดชบอร์ด",
  },
  {
    keywords: ["รดน้ำ", "ปั๊ม", "ทำงานจริง"],
    answer: "สวิตช์รดน้ำบนเว็บไซต์เป็นเพียงตัวจำลอง ไม่ได้สั่งงานปั๊มน้ำจริง ควรทดลองอุปกรณ์จริงภายใต้การดูแลของวิทยากรประจำฐานที่ 3",
    href: "../index.html#dashboard",
    link: "ดูส่วนจำลองระบบรดน้ำ",
  },
  {
    keywords: ["คู่มือ", "เตรียม"],
    answer: "คู่มือประกอบกิจกรรมมีแนวทางเตรียมพื้นที่ อุปกรณ์ การหมุนเวียนทั้ง 4 ฐาน รายชื่อวิทยากร ความปลอดภัย และเช็กลิสต์ผู้จัด",
    href: "assembly.html",
    link: "เปิดคู่มือประกอบกิจกรรม",
  },
  {
    keywords: ["handysense", "แฮนดี้เซนส์", "netpie", "cp2102", "line notify"],
    answer:
      "HandySense Web App (NECTEC/NSTDA) เข้าใช้งานที่ https://dashboard.handysense.io ด้วยบัญชี NETPIE 2020 แสดงการ์ดเซนเซอร์ 4 ค่า (อุณหภูมิ °C, ความชื้นอากาศ %, ความชื้นดิน %, แสง kLux) และสวิตช์ 4 ช่อง (Manual / Timer 3 ช่วงเวลา / Auto Min-Max) ตั้งค่าผ่าน USB Serial (CP2102) พร้อมรองรับ Line Notify และสมุดบันทึก",
    href: "diagnostics.html#handysense-guide",
    link: "เปิดคู่มือ HandySense Web App",
  },
  {
    keywords: ["bv2012", "วาล์ว", "ball valve", "esp32", "rtc", "cr1220", "hiecube", "relay", "ระบบเดิม", "ซ่อม"],
    answer:
      "ระบบเดิมของโรงเรียนประกอบด้วยตู้ปั๊มหลัก (RMMADE DZ47-63 C32, Mitsubishi S-T12, Overload), ตู้ย่อย (Smart Switch, MY2NJ Relay), บอร์ด ESP32 HandySense (HIECUBE 5V 15W, ถ่าน RTC Panasonic CR1220 3V, รีเลย์ HKE 10A) และวาล์ว BV2012-32 AC220V IP54 สามารถดูภาพถ่ายภาคสนาม ตารางวิเคราะห์อาการเสีย และบันทึกผลตรวจทดสอบได้ที่หน้าตรวจระบบเดิม",
    href: "diagnostics.html",
    link: "เปิดหน้าตรวจทดสอบระบบเดิม",
  },
  {
    keywords: ["ความปลอดภัย", "220v", "ไฟดูด", "เบรกเกอร์", "overload", "อันตราย"],
    answer:
      "คำเตือนความปลอดภัย AC 220V: ห้ามเปิดตู้ควบคุม วัดแรงดันไฟ หรือเปลี่ยนอุปกรณ์ขณะมีไฟเด็ดขาด ต้องตัดเบรกเกอร์หลัก (OFF) ยืนยันว่าไม่มีไฟ และให้ช่างไฟฟ้าหรือวิทยากรผู้มีคุณสมบัติเป็นผู้ดำเนินการเท่านั้น ภาพถ่ายภาคสนามใช้ระบุตำแหน่งอุปกรณ์ ไม่ใช่ผังวงจรไฟฟ้า",
    href: "diagnostics.html#troubleshooting",
    link: "ดูเช็กลิสต์ความปลอดภัย 5 จุด",
  },
  {
    keywords: ["แบบทดสอบ", "ทดสอบ", "pretest", "posttest", "ก่อนเรียน", "หลังเรียน", "ข้อสอบ"],
    answer: "สามารถทำแบบทดสอบก่อนเรียน (Pre-test) และหลังเรียน (Post-test) จำนวน 10 ข้อ ครอบคลุมทั้ง 4 ฐาน พร้อมระบบ HandySense และความปลอดภัยไฟฟ้า ตรวจคะแนนและดูคำอธิบายเฉลยได้ทันที",
    href: "quiz.html",
    link: "เปิดแบบทดสอบก่อน–หลังเรียน",
  },
  {
    keywords: ["ประเมิน", "ความคิดเห็น"],
    answer: "แบบประเมินไม่เก็บชื่อผู้ตอบ แต่จะบันทึกคะแนนและข้อเสนอแนะเมื่อระบบฐานข้อมูลได้รับการตั้งค่าแล้ว",
    href: "evaluation.html",
    link: "เปิดแบบประเมิน",
  },
  {
    keywords: ["เกียรติบัตร", "ใบรับรอง"],
    answer: "หน้าเกียรติบัตรเป็นฉบับร่างสำหรับตรวจรูปแบบเอกสารของโครงการอบรมวันที่ 31 มกราคม พ.ศ. 2570 ยังไม่ผ่านการลงนามอย่างเป็นทางการ",
    href: "certificate.html",
    link: "ดูเกียรติบัตรตัวอย่าง",
  },
  {
    keywords: ["โครงงาน", "ใบงาน"],
    answer: "ใบงานโครงงานช่วยวางปัญหา สมมติฐาน เซนเซอร์ ผลที่คาดหวัง วิธีทดสอบ และข้อควรระวัง ข้อมูลที่กรอกไม่ถูกส่งไปยังเซิร์ฟเวอร์",
    href: "project.html",
    link: "เปิดใบงานโครงงาน",
  },
  {
    keywords: ["โค้ด", "ตรรกะ", "เซนเซอร์"],
    answer: "บทเรียนจำลองแนวคิดอ่านค่าความชื้น เปรียบเทียบกับเกณฑ์ และพิจารณาคำแนะนำ โดยไม่ได้เชื่อมต่ออุปกรณ์จริง",
    href: "coding.html",
    link: "เปิดบทเรียนตรรกะควบคุม",
  },
];

const assistantForm = document.querySelector("#assistant-form");
const assistantQuery = document.querySelector("#assistant-query");
const assistantMessages = document.querySelector("#assistant-messages");

function addMessage(role, text, href, linkLabel) {
  const message = document.createElement("article");
  message.className = `assistant-message ${role === "user" ? "assistant-question" : "assistant-answer"}`;

  const heading = document.createElement("strong");
  heading.textContent = role === "user" ? "คุณ" : "ผู้ช่วย";
  const paragraph = document.createElement("p");
  paragraph.textContent = text;
  message.append(heading, paragraph);

  if (href && linkLabel) {
    const link = document.createElement("a");
    link.className = "assistant-link";
    link.href = href;
    link.textContent = linkLabel;
    message.append(link);
  }

  assistantMessages.append(message);
  assistantMessages.scrollTop = assistantMessages.scrollHeight;
}

function answerQuery(rawQuery) {
  const query = rawQuery.trim().toLocaleLowerCase();
  if (!query) return;

  addMessage("user", rawQuery);
  const match = faqEntries.find((entry) => entry.keywords.some((keyword) => query.includes(keyword)));
  if (match) {
    addMessage("assistant", match.answer, match.href, match.link);
  } else {
    addMessage(
      "assistant",
      "ยังไม่พบคำตอบในคลังข้อมูลนี้ ลองค้นคำว่า ฐานกิจกรรม, แดชบอร์ด, คู่มือ, โครงงาน หรือสอบถามผู้จัดกิจกรรมโดยตรง"
    );
  }
}

assistantForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  answerQuery(assistantQuery.value);
  assistantForm.reset();
  assistantQuery.focus();
});

document.querySelectorAll("[data-question]").forEach((button) => {
  button.addEventListener("click", () => answerQuery(button.dataset.question));
});
