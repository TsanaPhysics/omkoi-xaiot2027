<?php

declare(strict_types=1);

function sfGetCropProfiles(): array
{
    return [
        'lettuce_highland' => [
            'key' => 'lettuce_highland',
            'name_th' => 'ผักสลัดบนพื้นที่สูง (อมก๋อย)',
            'name_en' => 'Highland Lettuce',
            'description' => 'เหมาะกับผักสลัดกรีนโอ๊ค/เรดโอ๊คและผักใบเมืองหนาว ควบคุมความชื้นดินสม่ำเสมอและระบายอากาศป้องกันเชื้อรา',
            'vpd_min' => 0.4,
            'vpd_max' => 1.1,
            'thresholds' => [
                'temperature_c' => ['min' => 16.0, 'max' => 26.0],
                'air_humidity_pct' => ['min' => 55.0, 'max' => 80.0],
                'soil_moisture_pct' => ['min' => 50.0, 'max' => 75.0],
                'light_klux' => ['min' => 8.0, 'max' => 38.0],
                'soil_ph' => ['min' => 5.8, 'max' => 6.8],
            ],
        ],
        'strawberry_omkoi' => [
            'key' => 'strawberry_omkoi',
            'name_th' => 'สตรอว์เบอร์รีอมก๋อย',
            'name_en' => 'Omkoi Strawberry',
            'description' => 'เหมาะกับอากาศเย็นกลางคืนและแดดจัดกลางวัน รักษาความชื้นดินพอเหมาะไม่แฉะและ VPD ช่วงติดผล',
            'vpd_min' => 0.5,
            'vpd_max' => 1.3,
            'thresholds' => [
                'temperature_c' => ['min' => 14.0, 'max' => 25.0],
                'air_humidity_pct' => ['min' => 55.0, 'max' => 78.0],
                'soil_moisture_pct' => ['min' => 45.0, 'max' => 70.0],
                'light_klux' => ['min' => 12.0, 'max' => 48.0],
                'soil_ph' => ['min' => 5.5, 'max' => 6.5],
            ],
        ],
        'tomato_greenhouse' => [
            'key' => 'tomato_greenhouse',
            'name_th' => 'มะเขือเทศโรงเรือน',
            'name_en' => 'Greenhouse Tomato',
            'description' => 'ต้องการแสงสูงและ VPD ช่วงติดผล 0.8–1.4 kPa ระบายความร้อนเมื่ออุณหภูมิสูงกว่า 30°C',
            'vpd_min' => 0.8,
            'vpd_max' => 1.4,
            'thresholds' => [
                'temperature_c' => ['min' => 18.0, 'max' => 30.0],
                'air_humidity_pct' => ['min' => 50.0, 'max' => 75.0],
                'soil_moisture_pct' => ['min' => 45.0, 'max' => 72.0],
                'light_klux' => ['min' => 15.0, 'max' => 55.0],
                'soil_ph' => ['min' => 5.8, 'max' => 6.8],
            ],
        ],
        'melon_precision' => [
            'key' => 'melon_precision',
            'name_th' => 'เมลอนเกษตรประณีต',
            'name_en' => 'Precision Melon',
            'description' => 'ต้องการอุณหภูมิอุ่น แสงจัด และควบคุมน้ำแม่นยำเพื่อเพิ่มความหวาน (Brix) ป้องกันผลแตก',
            'vpd_min' => 0.8,
            'vpd_max' => 1.5,
            'thresholds' => [
                'temperature_c' => ['min' => 22.0, 'max' => 33.0],
                'air_humidity_pct' => ['min' => 48.0, 'max' => 72.0],
                'soil_moisture_pct' => ['min' => 40.0, 'max' => 68.0],
                'light_klux' => ['min' => 18.0, 'max' => 60.0],
                'soil_ph' => ['min' => 6.0, 'max' => 7.0],
            ],
        ],
        'arabica_coffee_agroforestry' => [
            'key' => 'arabica_coffee_agroforestry',
            'name_th' => 'กาแฟอะราบิกาวนเกษตร (อมก๋อย)',
            'name_en' => 'Omkoi Arabica Coffee Agroforestry',
            'description' => 'กาแฟอะราบิกา (Coffea arabica) ใต้ร่มเงาไม้ 35–65% ควบคุมความชื้นดิน 2 ระดับ (15 ซม. และ 35 ซม.) พร้อมเฝ้าระวังความเปียกใบป้องกันโรคราสนิมกาแฟ',
            'vpd_min' => 0.5,
            'vpd_max' => 1.1,
            'thresholds' => [
                'temperature_c' => ['min' => 15.0, 'max' => 24.0],
                'air_humidity_pct' => ['min' => 60.0, 'max' => 80.0],
                'soil_moisture_pct' => ['min' => 45.0, 'max' => 70.0],
                'soil_moisture_deep_pct' => ['min' => 40.0, 'max' => 75.0],
                'light_klux' => ['min' => 10.0, 'max' => 35.0],
                'leaf_wetness_pct' => ['min' => 0.0, 'max' => 60.0],
            ],
        ],
    ];
}

function sfGetCropProfile(string $key): array
{
    $profiles = sfGetCropProfiles();
    return $profiles[$key] ?? $profiles['lettuce_highland'];
}
