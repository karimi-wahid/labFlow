<?php

namespace App\Support\Catalog;

use App\Enums\InputType;
use App\Enums\SampleType;

/**
 * Starter test catalog seeded for every new laboratory (LMS-014).
 *
 * @phpstan-type RangeData array{
 *     gender: string,
 *     low?: int|float|null,
 *     high?: int|float|null,
 *     critical_low?: int|float|null,
 *     critical_high?: int|float|null,
 *     text_range?: string|null,
 * }
 * @phpstan-type ComponentData array{
 *     name: string,
 *     unit?: string|null,
 *     input_type: InputType,
 *     options?: array<int, string>|null,
 *     normal_value?: string|null,
 *     is_required?: bool,
 *     ranges?: array<int, RangeData>,
 * }
 * @phpstan-type TestData array{
 *     code: string,
 *     name: string,
 *     sample_type: SampleType,
 *     method?: string|null,
 *     price_minor: int,
 *     turnaround_hours?: int|null,
 *     components: array<int, ComponentData>,
 * }
 * @phpstan-type CategoryData array{
 *     name: string,
 *     tests: array<int, TestData>,
 * }
 */
class StarterCatalog
{
    /**
     * Categories and tests in display order.
     *
     * @return array<int, CategoryData>
     */
    public function categories(): array
    {
        return [
            [
                'name' => 'Hematology',
                'tests' => [
                    $this->test(
                        code: 'CBC',
                        name: 'Complete Blood Count',
                        sampleType: SampleType::Blood,
                        method: 'Automated hematology analyzer',
                        priceMinor: 35_000,
                        turnaroundHours: 4,
                        components: [
                            $this->numeric('Hemoglobin', 'g/dL', [
                                $this->range(13.5, 17.5, 7.0, 20.0, 'male'),
                                $this->range(12.0, 15.5, 7.0, 20.0, 'female'),
                            ]),
                            $this->numeric('WBC', 'x10^3/µL', [
                                $this->range(4.0, 11.0, 2.0, 30.0),
                            ]),
                            $this->numeric('Platelets', 'x10^3/µL', [
                                $this->range(150, 450, 50, 1000),
                            ]),
                            $this->numeric('RBC', 'x10^6/µL', [
                                $this->range(4.5, 5.9, gender: 'male'),
                                $this->range(4.1, 5.1, gender: 'female'),
                            ]),
                            $this->numeric('Hematocrit', '%', [
                                $this->range(41, 53, gender: 'male'),
                                $this->range(36, 46, gender: 'female'),
                            ]),
                            $this->numeric('MCV', 'fL', [
                                $this->range(80, 100),
                            ]),
                            $this->numeric('MCH', 'pg', [
                                $this->range(27, 33),
                            ]),
                            $this->numeric('MCHC', 'g/dL', [
                                $this->range(32, 36),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'ESR',
                        name: 'Erythrocyte Sedimentation Rate',
                        sampleType: SampleType::Blood,
                        method: 'Westergren',
                        priceMinor: 15_000,
                        turnaroundHours: 2,
                        components: [
                            $this->numeric('ESR (1 hour)', 'mm/hr', [
                                $this->range(0, 15, gender: 'male'),
                                $this->range(0, 20, gender: 'female'),
                            ]),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Biochemistry',
                'tests' => [
                    $this->test(
                        code: 'FBS',
                        name: 'Fasting Blood Sugar',
                        sampleType: SampleType::Serum,
                        method: 'Hexokinase',
                        priceMinor: 15_000,
                        turnaroundHours: 2,
                        components: [
                            $this->numeric('Fasting Glucose', 'mg/dL', [
                                $this->range(70, 100, 40, 400),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'RBS',
                        name: 'Random Blood Sugar',
                        sampleType: SampleType::Serum,
                        method: 'Hexokinase',
                        priceMinor: 15_000,
                        turnaroundHours: 1,
                        components: [
                            $this->numeric('Random Glucose', 'mg/dL', [
                                $this->range(70, 140, 40, 400),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'HBA1C',
                        name: 'HbA1c',
                        sampleType: SampleType::Blood,
                        method: 'HPLC',
                        priceMinor: 45_000,
                        turnaroundHours: 24,
                        components: [
                            $this->numeric('HbA1c', '%', [
                                $this->range(4.0, 5.6, criticalHigh: 10.0),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'LIPID',
                        name: 'Lipid Profile',
                        sampleType: SampleType::Serum,
                        method: 'Enzymatic colorimetric',
                        priceMinor: 55_000,
                        turnaroundHours: 8,
                        components: [
                            $this->numeric('Total Cholesterol', 'mg/dL', [
                                $this->range(125, 200, criticalHigh: 300),
                            ]),
                            $this->numeric('Triglycerides', 'mg/dL', [
                                $this->range(0, 150, criticalHigh: 500),
                            ]),
                            $this->numeric('HDL Cholesterol', 'mg/dL', [
                                $this->range(40, 60, gender: 'male'),
                                $this->range(50, 70, gender: 'female'),
                            ]),
                            $this->numeric('LDL Cholesterol', 'mg/dL', [
                                $this->range(0, 100, criticalHigh: 190),
                            ]),
                            $this->numeric('VLDL Cholesterol', 'mg/dL', [
                                $this->range(2, 30),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'LFT',
                        name: 'Liver Function Test',
                        sampleType: SampleType::Serum,
                        method: 'Colorimetric',
                        priceMinor: 65_000,
                        turnaroundHours: 8,
                        components: [
                            $this->numeric('ALT (SGPT)', 'U/L', [
                                $this->range(7, 56, criticalHigh: 500, gender: 'male'),
                                $this->range(7, 45, criticalHigh: 500, gender: 'female'),
                            ]),
                            $this->numeric('AST (SGOT)', 'U/L', [
                                $this->range(10, 40, criticalHigh: 500, gender: 'male'),
                                $this->range(10, 32, criticalHigh: 500, gender: 'female'),
                            ]),
                            $this->numeric('ALP', 'U/L', [
                                $this->range(44, 147),
                            ]),
                            $this->numeric('Total Bilirubin', 'mg/dL', [
                                $this->range(0.2, 1.2, criticalHigh: 10.0),
                            ]),
                            $this->numeric('Direct Bilirubin', 'mg/dL', [
                                $this->range(0.0, 0.3),
                            ]),
                            $this->numeric('Total Protein', 'g/dL', [
                                $this->range(6.0, 8.3),
                            ]),
                            $this->numeric('Albumin', 'g/dL', [
                                $this->range(3.5, 5.5),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'RFT',
                        name: 'Renal Function Test',
                        sampleType: SampleType::Serum,
                        method: 'Colorimetric',
                        priceMinor: 65_000,
                        turnaroundHours: 8,
                        components: [
                            $this->numeric('Creatinine', 'mg/dL', [
                                $this->range(0.7, 1.3, criticalHigh: 5.0, gender: 'male'),
                                $this->range(0.6, 1.1, criticalHigh: 5.0, gender: 'female'),
                            ]),
                            $this->numeric('Urea', 'mg/dL', [
                                $this->range(15, 45, criticalHigh: 150),
                            ]),
                            $this->numeric('BUN', 'mg/dL', [
                                $this->range(7, 20, criticalHigh: 70),
                            ]),
                            $this->numeric('Uric Acid', 'mg/dL', [
                                $this->range(3.4, 7.0, gender: 'male'),
                                $this->range(2.4, 6.0, gender: 'female'),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'ELECTROLYTES',
                        name: 'Serum Electrolytes',
                        sampleType: SampleType::Serum,
                        method: 'Ion selective electrode',
                        priceMinor: 40_000,
                        turnaroundHours: 4,
                        components: [
                            $this->numeric('Sodium', 'mmol/L', [
                                $this->range(135, 145, 120, 160),
                            ]),
                            $this->numeric('Potassium', 'mmol/L', [
                                $this->range(3.5, 5.1, 2.5, 6.5),
                            ]),
                            $this->numeric('Chloride', 'mmol/L', [
                                $this->range(98, 107),
                            ]),
                            $this->numeric('Bicarbonate', 'mmol/L', [
                                $this->range(22, 29),
                            ]),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Hormones',
                'tests' => [
                    $this->test(
                        code: 'THYROID',
                        name: 'Thyroid Function Test',
                        sampleType: SampleType::Serum,
                        method: 'Chemiluminescence immunoassay',
                        priceMinor: 85_000,
                        turnaroundHours: 24,
                        components: [
                            $this->numeric('TSH', 'µIU/mL', [
                                $this->range(0.4, 4.0, 0.01, 50.0),
                            ]),
                            $this->numeric('Free T3', 'pg/mL', [
                                $this->range(2.3, 4.2),
                            ]),
                            $this->numeric('Free T4', 'ng/dL', [
                                $this->range(0.8, 1.8),
                            ]),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Serology',
                'tests' => [
                    $this->test(
                        code: 'CRP',
                        name: 'C-Reactive Protein',
                        sampleType: SampleType::Serum,
                        method: 'Immunoturbidimetric',
                        priceMinor: 25_000,
                        turnaroundHours: 4,
                        components: [
                            $this->numeric('CRP', 'mg/L', [
                                $this->range(0, 5, criticalHigh: 200),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'ASO',
                        name: 'Anti-Streptolysin O',
                        sampleType: SampleType::Serum,
                        method: 'Latex agglutination',
                        priceMinor: 30_000,
                        turnaroundHours: 8,
                        components: [
                            $this->numeric('ASO', 'IU/mL', [
                                $this->range(0, 200),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'RA',
                        name: 'Rheumatoid Factor',
                        sampleType: SampleType::Serum,
                        method: 'Latex agglutination',
                        priceMinor: 30_000,
                        turnaroundHours: 8,
                        components: [
                            $this->numeric('Rheumatoid Factor', 'IU/mL', [
                                $this->range(0, 20),
                            ]),
                        ],
                    ),
                    $this->test(
                        code: 'HBSAG',
                        name: 'Hepatitis B Surface Antigen',
                        sampleType: SampleType::Serum,
                        method: 'Rapid immunochromatography',
                        priceMinor: 25_000,
                        turnaroundHours: 4,
                        components: [
                            $this->select('HBsAg', ['Negative', 'Positive'], 'Negative', 'Negative'),
                        ],
                    ),
                    $this->test(
                        code: 'HCV',
                        name: 'Hepatitis C Antibody',
                        sampleType: SampleType::Serum,
                        method: 'Rapid immunochromatography',
                        priceMinor: 30_000,
                        turnaroundHours: 4,
                        components: [
                            $this->select('Anti-HCV', ['Negative', 'Positive'], 'Negative', 'Negative'),
                        ],
                    ),
                    $this->test(
                        code: 'HIV',
                        name: 'HIV Antibody',
                        sampleType: SampleType::Serum,
                        method: 'Rapid immunochromatography',
                        priceMinor: 25_000,
                        turnaroundHours: 4,
                        components: [
                            $this->select('Anti-HIV 1/2', ['Negative', 'Positive', 'Indeterminate'], 'Negative', 'Negative'),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Urinalysis',
                'tests' => [
                    $this->test(
                        code: 'URINE_RE',
                        name: 'Urine Routine Examination',
                        sampleType: SampleType::Urine,
                        method: 'Dipstick and microscopy',
                        priceMinor: 20_000,
                        turnaroundHours: 4,
                        components: [
                            $this->select('Color', ['Pale Yellow', 'Yellow', 'Dark Yellow', 'Red', 'Brown'], 'Pale Yellow', 'Pale Yellow to Yellow'),
                            $this->select('Appearance', ['Clear', 'Slightly Turbid', 'Turbid'], 'Clear', 'Clear'),
                            $this->numeric('pH', 'pH units', [
                                $this->range(4.5, 8.0),
                            ]),
                            $this->numeric('Specific Gravity', 'ratio', [
                                $this->range(1.005, 1.03),
                            ]),
                            $this->select('Protein', ['Negative', 'Trace', '1+', '2+', '3+', '4+'], 'Negative', 'Negative'),
                            $this->select('Glucose', ['Negative', 'Trace', '1+', '2+', '3+', '4+'], 'Negative', 'Negative'),
                            $this->select('Ketones', ['Negative', 'Trace', 'Positive'], 'Negative', 'Negative'),
                            $this->select('Blood', ['Negative', 'Trace', '1+', '2+', '3+'], 'Negative', 'Negative'),
                            $this->select('Nitrite', ['Negative', 'Positive'], 'Negative', 'Negative'),
                            $this->select('Leukocyte Esterase', ['Negative', 'Trace', '1+', '2+', '3+'], 'Negative', 'Negative'),
                            $this->select('Bilirubin', ['Negative', 'Positive'], 'Negative', 'Negative'),
                            $this->select('Urobilinogen', ['Normal', 'Increased'], 'Normal', 'Normal', isRequired: false),
                            $this->numeric('WBC', '/HPF', [
                                $this->range(0, 5),
                            ]),
                            $this->numeric('RBC', '/HPF', [
                                $this->range(0, 2),
                            ]),
                            $this->select('Epithelial Cells', ['Few', 'Moderate', 'Many'], 'Few', 'Few'),
                            $this->select('Casts', ['None', 'Hyaline', 'Granular', 'RBC Casts'], 'None', 'None'),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Stool Examination',
                'tests' => [
                    $this->test(
                        code: 'STOOL_RE',
                        name: 'Stool Routine Examination',
                        sampleType: SampleType::Stool,
                        method: 'Macroscopic and microscopy',
                        priceMinor: 15_000,
                        turnaroundHours: 4,
                        components: [
                            $this->select('Color', ['Brown', 'Yellow', 'Green', 'Black', 'Red'], 'Brown', 'Brown'),
                            $this->select('Consistency', ['Formed', 'Soft', 'Loose', 'Watery', 'Hard'], 'Formed', 'Formed'),
                            $this->select('Ova & Parasites', ['Not Seen', 'Seen'], 'Not Seen', 'Not Seen'),
                            $this->select('Occult Blood', ['Negative', 'Positive'], 'Negative', 'Negative'),
                            $this->numeric('WBC', '/HPF', [
                                $this->range(0, 2),
                            ]),
                            $this->numeric('RBC', '/HPF', [
                                $this->range(0, 1),
                            ]),
                        ],
                    ),
                ],
            ],
            [
                'name' => 'Microbiology',
                'tests' => [
                    $this->test(
                        code: 'URINE_CULTURE',
                        name: 'Urine Culture',
                        sampleType: SampleType::Urine,
                        method: 'Culture and sensitivity',
                        priceMinor: 50_000,
                        turnaroundHours: 48,
                        components: [
                            $this->text('Colony Count', 'No significant growth', 'No significant growth (< 10^4 CFU/mL)'),
                            $this->text('Organism Isolated', 'No growth', 'No growth'),
                            $this->text('Antibiotic Sensitivity', 'Not applicable', 'Not applicable', isRequired: false),
                        ],
                    ),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, ComponentData>  $components
     * @return TestData
     */
    private function test(
        string $code,
        string $name,
        SampleType $sampleType,
        string $method,
        int $priceMinor,
        ?int $turnaroundHours,
        array $components,
    ): array {
        return [
            'code' => $code,
            'name' => $name,
            'sample_type' => $sampleType,
            'method' => $method,
            'price_minor' => $priceMinor,
            'turnaround_hours' => $turnaroundHours,
            'components' => $components,
        ];
    }

    /**
     * @param  array<int, RangeData>  $ranges
     * @return ComponentData
     */
    private function numeric(string $name, ?string $unit, array $ranges, bool $isRequired = true): array
    {
        return [
            'name' => $name,
            'unit' => $unit,
            'input_type' => InputType::Numeric,
            'is_required' => $isRequired,
            'ranges' => $ranges,
        ];
    }

    /**
     * @return RangeData
     */
    private function range(
        int|float $low,
        int|float $high,
        int|float|null $criticalLow = null,
        int|float|null $criticalHigh = null,
        string $gender = 'any',
    ): array {
        return [
            'gender' => $gender,
            'low' => $low,
            'high' => $high,
            'critical_low' => $criticalLow,
            'critical_high' => $criticalHigh,
        ];
    }

    /**
     * @return ComponentData
     */
    private function text(string $name, string $normalValue, string $textRange, bool $isRequired = true): array
    {
        return [
            'name' => $name,
            'input_type' => InputType::Text,
            'normal_value' => $normalValue,
            'is_required' => $isRequired,
            'ranges' => [
                [
                    'gender' => 'any',
                    'text_range' => $textRange,
                ],
            ],
        ];
    }

    /**
     * @param  array<int, string>  $options
     * @return ComponentData
     */
    private function select(
        string $name,
        array $options,
        string $normalValue,
        string $textRange,
        bool $isRequired = true,
    ): array {
        return [
            'name' => $name,
            'input_type' => InputType::Select,
            'options' => $options,
            'normal_value' => $normalValue,
            'is_required' => $isRequired,
            'ranges' => [
                [
                    'gender' => 'any',
                    'text_range' => $textRange,
                ],
            ],
        ];
    }
}
