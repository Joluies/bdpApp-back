<?php

namespace Tests\Unit;

use App\Rules\DniRule;
use App\Rules\PhoneNumberRule;
use App\Rules\RucRule;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidationRulesTest extends TestCase
{
    /**
     * Test DNI validation rule
     */
    public function test_dni_rule_valid()
    {
        $rule = new DniRule();
        
        // DNI válidos
        $this->assertTrue($this->validateRule($rule, '12345678'));
        $this->assertTrue($this->validateRule($rule, '87654321'));
        $this->assertTrue($this->validateRule($rule, '11223344'));
    }

    public function test_dni_rule_invalid()
    {
        $rule = new DniRule();
        
        // DNI inválidos
        $this->assertFalse($this->validateRule($rule, '1234567'));   // 7 dígitos
        $this->assertFalse($this->validateRule($rule, '123456789')); // 9 dígitos
        $this->assertFalse($this->validateRule($rule, '02345678'));  // Empieza con 0
        $this->assertFalse($this->validateRule($rule, 'abcdefgh'));  // Letras
        $this->assertFalse($this->validateRule($rule, '1234 5678')); // Con espacio
    }

    /**
     * Test RUC validation rule
     */
    public function test_ruc_rule_valid()
    {
        $rule = new RucRule();
        
        // RUC válidos
        $this->assertTrue($this->validateRule($rule, '10123456789')); // Empieza con 10
        $this->assertTrue($this->validateRule($rule, '20123456789')); // Empieza con 20
    }

    public function test_ruc_rule_invalid()
    {
        $rule = new RucRule();
        
        // RUC inválidos
        $this->assertFalse($this->validateRule($rule, '1012345678'));  // 10 dígitos
        $this->assertFalse($this->validateRule($rule, '101234567890')); // 12 dígitos
        $this->assertFalse($this->validateRule($rule, '30123456789'));  // Empieza con 30
        $this->assertFalse($this->validateRule($rule, '12345678901'));  // No empieza con 10 o 20
        $this->assertFalse($this->validateRule($rule, 'abcdefghijk')); // Letras
    }

    /**
     * Test Phone Number validation rule
     */
    public function test_phone_number_rule_valid()
    {
        $rule = new PhoneNumberRule();
        
        // Números válidos
        $this->assertTrue($this->validateRule($rule, '912345678'));
        $this->assertTrue($this->validateRule($rule, '987654321'));
        $this->assertTrue($this->validateRule($rule, '911223344'));
    }

    public function test_phone_number_rule_invalid()
    {
        $rule = new PhoneNumberRule();
        
        // Números inválidos
        $this->assertFalse($this->validateRule($rule, '812345678'));  // No empieza con 9
        $this->assertFalse($this->validateRule($rule, '91234567'));    // 8 dígitos
        $this->assertFalse($this->validateRule($rule, '9123456789')); // 10 dígitos
        $this->assertFalse($this->validateRule($rule, 'abcdefghij')); // Letras
        $this->assertFalse($this->validateRule($rule, '912 345678'));  // Con espacio
    }

    /**
     * Helper method to test validation rules
     */
    private function validateRule($rule, $value): bool
    {
        $validator = Validator::make(
            ['test_field' => $value],
            ['test_field' => $rule]
        );

        return !$validator->fails();
    }
}