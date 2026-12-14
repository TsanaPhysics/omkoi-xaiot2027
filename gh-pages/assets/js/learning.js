const tempInput = document.querySelector("#temp-input");
const humidityInput = document.querySelector("#humidity-input");
const soilInput = document.querySelector("#soil-input");
const lightInput = document.querySelector("#light-input");
const thresholdInput = document.querySelector("#threshold-input");
const tempThresholdInput = document.querySelector("#temp-threshold-input");

const tempOutput = document.querySelector("#temp-output");
const humidityOutput = document.querySelector("#humidity-output");
const soilOutput = document.querySelector("#soil-output");
const lightOutput = document.querySelector("#light-output");
const thresholdOutput = document.querySelector("#threshold-output");
const tempThresholdOutput = document.querySelector("#temp-threshold-output");

const recommendation = document.querySelector("#recommendation");
const actuatorPump = document.querySelector("#actuator-pump");
const actuatorFan = document.querySelector("#actuator-fan");
const actuatorAlert = document.querySelector("#actuator-alert");
const codePreview = document.querySelector("#code-preview");
const codeTabs = document.querySelectorAll("[data-code-lang]");
const scenarioButtons = document.querySelectorAll("[data-sim-preset]");

let activeLang = "esp32";

const simPresets = {
  morning: { temp: 18, humidity: 78, soil: 66, light: 14 },
  noon: { temp: 35, humidity: 42, soil: 32, light: 62 },
  rain: { temp: 21, humidity: 92, soil: 84, light: 7 },
};

function renderCodeSnippet({ temp, humidity, soil, light, soilMin, tempMax, needsWater, needsCooling, highHumidityRisk }) {
  if (!codePreview) return;
  if (activeLang === "python") {
    codePreview.textContent = `# GLOBE xAIoT Edge AI Decision Logic (Python)
sensor = {
    "temp_c": ${temp},
    "air_humidity": ${humidity},
    "soil_moisture": ${soil},
    "light_klux": ${light},
}

pump_on = sensor["soil_moisture"] < ${soilMin}        # -> ${needsWater ? "True" : "False"}
cooling_on = sensor["temp_c"] >= ${tempMax}          # -> ${needsCooling ? "True" : "False"}
fungus_risk = sensor["air_humidity"] >= 85           # -> ${highHumidityRisk ? "True" : "False"}

if pump_on:
    print("ACTION: เปิดวาล์วรดน้ำ (ความชื้นดินต่ำกว่าเกณฑ์)")
if cooling_on:
    print("ACTION: เปิดพัดลม/พ่นหมอกลดอุณหภูมิโรงเรือน")
if fungus_risk:
    print("AI ALERT: ความชื้นสัมพัทธ์สูง ควรระบายอากาศป้องกันเชื้อรา")`;
  } else {
    codePreview.textContent = `// GLOBE xAIoT Smart Greenhouse Controller (ESP32 C++)
const float SOIL_MIN = ${soilMin}.0;
const float TEMP_MAX = ${tempMax}.0;

float tempC = ${temp}.0;       // DHT22 / SHT31
float airHum = ${humidity}.0;  // %RH
float soilPct = ${soil}.0;     // Capacitive Soil Sensor
float lightKlux = ${light}.0;  // BH1750 Lux Sensor

bool pumpOn = (soilPct < SOIL_MIN);     // ${needsWater ? "HIGH (เปิดปั๊ม)" : "LOW (ปิดปั๊ม)"}
bool fanOn  = (tempC >= TEMP_MAX);      // ${needsCooling ? "HIGH (เปิดพัดลม)" : "LOW (ปิดพัดลม)"}

digitalWrite(RELAY_PUMP, pumpOn ? HIGH : LOW);
digitalWrite(RELAY_FAN,  fanOn  ? HIGH : LOW);`;
  }
}

if (soilInput && thresholdInput && soilOutput && thresholdOutput && recommendation) {
  const updateSimulation = () => {
    const temp = tempInput ? Number(tempInput.value) : 26;
    const humidity = humidityInput ? Number(humidityInput.value) : 65;
    const soil = Number(soilInput.value);
    const light = lightInput ? Number(lightInput.value) : 32;
    const soilMin = Number(thresholdInput.value);
    const tempMax = tempThresholdInput ? Number(tempThresholdInput.value) : 32;

    if (tempOutput) tempOutput.value = `${temp}°C`;
    if (humidityOutput) humidityOutput.value = `${humidity}%`;
    soilOutput.value = `${soil}%`;
    if (lightOutput) lightOutput.value = `${light} klux`;
    thresholdOutput.value = `${soilMin}%`;
    if (tempThresholdOutput) tempThresholdOutput.value = `${tempMax}°C`;

    const needsWater = soil < soilMin;
    const needsCooling = temp >= tempMax;
    const highHumidityRisk = humidity >= 85;
    const lowLight = light < 12;

    if (actuatorPump) {
      actuatorPump.textContent = needsWater ? "ปั๊มน้ำ: เปิด (ON)" : "ปั๊มน้ำ: ปิด (OFF)";
      actuatorPump.classList.toggle("is-on", needsWater);
    }
    if (actuatorFan) {
      actuatorFan.textContent = needsCooling ? "พัดลม/พ่นหมอก: เปิด (ON)" : "พัดลม/พ่นหมอก: ปิด (OFF)";
      actuatorFan.classList.toggle("is-on", needsCooling);
    }
    if (actuatorAlert) {
      const alertText = highHumidityRisk
        ? "แจ้งเตือน GLOBE: ความชื้นสูงเสี่ยงเชื้อรา"
        : lowLight
        ? "แจ้งเตือน GLOBE: แสงน้อย ควรติดตามการสังเคราะห์แสง"
        : "สถานะสิ่งแวดล้อม: ปกติ";
      actuatorAlert.textContent = alertText;
      actuatorAlert.classList.toggle("is-warn", highHumidityRisk || lowLight);
    }

    const actions = [];
    if (needsWater) actions.push(`ความชื้นดิน (${soil}%) ต่ำกว่าเกณฑ์ (${soilMin}%) → แนะนำเปิดระบบรดน้ำ`);
    if (needsCooling) actions.push(`อุณหภูมิ (${temp}°C) สูงถึงเกณฑ์ (${tempMax}°C) → แนะนำเปิดพัดลม/พ่นหมอก`);
    if (highHumidityRisk) actions.push(`ความชื้นอากาศสูง (${humidity}%) → ควรเปิดช่องระบายอากาศลดความเสี่ยงโรคพืช`);
    if (lowLight) actions.push(`ความเข้มแสงต่ำ (${light} klux) → ควรบันทึกข้อมูลเมฆ/แสงตามแนวทาง GLOBE`);

    const hasAlert = needsWater || needsCooling || highHumidityRisk;
    recommendation.classList.toggle("needs-water", hasAlert);
    const strongEl = recommendation.querySelector("strong");
    const spanEl = recommendation.querySelector("span");
    if (strongEl) {
      strongEl.textContent = hasAlert
        ? "AIoT แนะนำให้ปรับสภาพแวดล้อมในโรงเรือน"
        : "สภาพแวดล้อมอยู่ในช่วงเหมาะสมต่อการเจริญเติบโต";
    }
    if (spanEl) {
      spanEl.textContent =
        actions.length > 0
          ? actions.join(" · ")
          : `อุณหภูมิ ${temp}°C, ความชื้นดิน ${soil}% (เกณฑ์ ${soilMin}%) และความชื้นอากาศ ${humidity}% อยู่ในเกณฑ์สมดุล`;
    }

    renderCodeSnippet({
      temp,
      humidity,
      soil,
      light,
      soilMin,
      tempMax,
      needsWater,
      needsCooling,
      highHumidityRisk,
    });
  };

  [tempInput, humidityInput, soilInput, lightInput, thresholdInput, tempThresholdInput].forEach((input) => {
    input?.addEventListener("input", updateSimulation);
  });

  codeTabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      activeLang = tab.dataset.codeLang || "esp32";
      codeTabs.forEach((btn) => {
        const active = btn === tab;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-selected", String(active));
      });
      updateSimulation();
    });
  });

  scenarioButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
      const preset = simPresets[btn.dataset.simPreset];
      if (!preset) return;
      if (tempInput) tempInput.value = String(preset.temp);
      if (humidityInput) humidityInput.value = String(preset.humidity);
      soilInput.value = String(preset.soil);
      if (lightInput) lightInput.value = String(preset.light);
      updateSimulation();
    });
  });

  updateSimulation();
}
