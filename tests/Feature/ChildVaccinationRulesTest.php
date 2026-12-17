<?php

namespace Tests\Feature;

use App\Support\ChildVaccinationRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ChildVaccinationRulesTest extends TestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'vaccine_name' => 'АКДС',
            'disease' => 'Коклюш, дифтерия, столбняк',
            'status' => 'planned',
            'planned_at' => '2026-12-20',
            'vaccinated_at' => null,
            'dose' => '1-я доза',
            'batch_number' => 'ABC123',
            'manufacturer' => 'Производитель',
            'institution' => 'Детская поликлиника',
            'reaction' => null,
            'notes' => null,
        ], $overrides);
    }

    private function validate(array $data)
    {
        return Validator::make(
            $data,
            ChildVaccinationRules::rules()
        );
    }

    public function test_valid_planned_vaccination_passes_validation(): void
    {
        $validator = $this->validate($this->validData());

        $this->assertTrue($validator->passes());
    }

    public function test_valid_completed_vaccination_passes_validation(): void
    {
        $validator = $this->validate($this->validData([
            'status' => 'completed',
            'vaccinated_at' => '2026-12-15',
        ]));

        $this->assertTrue($validator->passes());
    }

    public function test_vaccine_name_is_required(): void
    {
        $validator = $this->validate($this->validData([
            'vaccine_name' => '',
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'vaccine_name',
            $validator->errors()->toArray()
        );
    }

    public function test_status_must_be_allowed(): void
    {
        $validator = $this->validate($this->validData([
            'status' => 'unknown',
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'status',
            $validator->errors()->toArray()
        );
    }

    public function test_planned_vaccination_requires_planned_date(): void
    {
        $validator = $this->validate($this->validData([
            'planned_at' => null,
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'planned_at',
            $validator->errors()->toArray()
        );
    }

    public function test_planned_vaccination_cannot_have_actual_date(): void
    {
        $validator = $this->validate($this->validData([
            'vaccinated_at' => '2026-12-15',
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'vaccinated_at',
            $validator->errors()->toArray()
        );
    }

    public function test_completed_vaccination_requires_actual_date(): void
    {
        $validator = $this->validate($this->validData([
            'status' => 'completed',
            'planned_at' => null,
            'vaccinated_at' => null,
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'vaccinated_at',
            $validator->errors()->toArray()
        );
    }

    public function test_completed_vaccination_can_keep_planned_date(): void
    {
        $validator = $this->validate($this->validData([
            'status' => 'completed',
            'planned_at' => '2026-12-10',
            'vaccinated_at' => '2026-12-15',
        ]));

        $this->assertTrue($validator->passes());
    }

    public function test_dates_must_have_valid_format(): void
    {
        $validator = $this->validate($this->validData([
            'planned_at' => '20.12.2026',
        ]));

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey(
            'planned_at',
            $validator->errors()->toArray()
        );
    }

    public function test_optional_fields_can_be_empty(): void
    {
        $validator = $this->validate($this->validData([
            'disease' => null,
            'dose' => null,
            'batch_number' => null,
            'manufacturer' => null,
            'institution' => null,
            'reaction' => null,
            'notes' => null,
        ]));

        $this->assertTrue($validator->passes());
    }

    public function test_prepare_for_save_trims_strings_and_converts_empty_values_to_null(): void
    {
        $data = ChildVaccinationRules::prepareForSave([
            'vaccine_name' => '  АКДС  ',
            'disease' => '  ',
            'dose' => '  1-я доза  ',
            'notes' => '  Примечание  ',
        ]);

        $this->assertSame('АКДС', $data['vaccine_name']);
        $this->assertNull($data['disease']);
        $this->assertSame('1-я доза', $data['dose']);
        $this->assertSame('Примечание', $data['notes']);
    }
}
