<?php

namespace Tests\Feature;

use App\Support\ChildMedicalRecordRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ChildMedicalRecordRulesTest extends TestCase
{
    private function validData(): array
    {
        return [
            'type' => 'doctor_visit',
            'title' => 'Осмотр педиатра',
            'occurred_at' => '2026-12-15',
            'diagnosis' => 'Без отклонений',
            'specialist' => 'Педиатр',
            'institution' => 'Детская поликлиника',
            'notes' => 'Плановый осмотр',
        ];
    }

    public function test_valid_medical_record_passes_validation(): void
    {
        $validator = Validator::make(
            $this->validData(),
            ChildMedicalRecordRules::rules(),
        );

        $this->assertTrue($validator->passes());
    }

    public function test_all_allowed_types_pass_validation(): void
    {
        foreach (ChildMedicalRecordRules::TYPES as $type) {
            $data = $this->validData();
            $data['type'] = $type;

            $validator = Validator::make(
                $data,
                ChildMedicalRecordRules::rules(),
            );

            $this->assertTrue(
                $validator->passes(),
                "Тип {$type} должен проходить валидацию.",
            );
        }
    }

    public function test_invalid_type_fails_validation(): void
    {
        $data = $this->validData();
        $data['type'] = 'unknown';

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('type', $validator->errors()->toArray());
    }

    public function test_title_is_required(): void
    {
        $data = $this->validData();
        $data['title'] = '';

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('title', $validator->errors()->toArray());
    }

    public function test_occurred_at_is_required(): void
    {
        $data = $this->validData();
        $data['occurred_at'] = '';

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('occurred_at', $validator->errors()->toArray());
    }

    public function test_occurred_at_must_have_valid_date_format(): void
    {
        $data = $this->validData();
        $data['occurred_at'] = '15.12.2026';

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_optional_fields_can_be_empty(): void
    {
        $data = $this->validData();

        $data['diagnosis'] = null;
        $data['specialist'] = null;
        $data['institution'] = null;
        $data['notes'] = null;

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertTrue($validator->passes());
    }

    public function test_title_cannot_exceed_150_characters(): void
    {
        $data = $this->validData();
        $data['title'] = str_repeat('А', 151);

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_specialist_cannot_exceed_150_characters(): void
    {
        $data = $this->validData();
        $data['specialist'] = str_repeat('А', 151);

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_institution_cannot_exceed_200_characters(): void
    {
        $data = $this->validData();
        $data['institution'] = str_repeat('А', 201);

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_diagnosis_cannot_exceed_5000_characters(): void
    {
        $data = $this->validData();
        $data['diagnosis'] = str_repeat('А', 5001);

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_notes_cannot_exceed_5000_characters(): void
    {
        $data = $this->validData();
        $data['notes'] = str_repeat('А', 5001);

        $validator = Validator::make(
            $data,
            ChildMedicalRecordRules::rules(),
        );

        $this->assertFalse($validator->passes());
    }

    public function test_prepare_for_save_trims_text_fields(): void
    {
        $data = $this->validData();

        $data['title'] = '  Осмотр педиатра  ';
        $data['diagnosis'] = '  Без отклонений  ';
        $data['specialist'] = '  Педиатр  ';

        $prepared = ChildMedicalRecordRules::prepareForSave($data);

        $this->assertSame('Осмотр педиатра', $prepared['title']);
        $this->assertSame('Без отклонений', $prepared['diagnosis']);
        $this->assertSame('Педиатр', $prepared['specialist']);
    }

    public function test_prepare_for_save_converts_empty_optional_fields_to_null(): void
    {
        $data = $this->validData();

        $data['diagnosis'] = '   ';
        $data['specialist'] = '';
        $data['institution'] = '  ';
        $data['notes'] = '';

        $prepared = ChildMedicalRecordRules::prepareForSave($data);

        $this->assertNull($prepared['diagnosis']);
        $this->assertNull($prepared['specialist']);
        $this->assertNull($prepared['institution']);
        $this->assertNull($prepared['notes']);
    }
}
