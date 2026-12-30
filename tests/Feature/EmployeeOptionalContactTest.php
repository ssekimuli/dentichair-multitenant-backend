<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\RolePermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeOptionalContactTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Employee $admin;
    private RolePermission $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->role = RolePermission::firstOrCreate(['id' => 1], [
            'name' => 'Dentist',
            'permissions' => []
        ]);

        $this->branch = Branch::firstOrCreate(['id' => 1], [
            'name' => 'Downtown Clinic',
            'address' => '123 Main St',
            'currency' => 'KES'
        ]);

        $this->admin = Employee::factory()->create([
            'role_id' => $this->role->id,
            'role' => $this->role->name,
            'branch_id' => $this->branch->id
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'No Contact Staff',
            'role_id' => $this->role->id,
            'salary' => 48000,
            'hire_date' => '2026-09-22',
            'branch_id' => $this->branch->id,
        ], $overrides);
    }

    public function test_create_staff_without_email_or_phone(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/employees', $this->payload());

        $response->assertStatus(201);
        $this->assertDatabaseHas('employees', ['name' => 'No Contact Staff', 'email' => null, 'phone' => null]);
    }

    public function test_create_staff_with_phone_only(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/employees', $this->payload([
            'phone' => '+256 700 000000',
        ]));

        $response->assertStatus(201);
        $this->assertDatabaseHas('employees', ['name' => 'No Contact Staff', 'email' => null, 'phone' => '+256 700 000000']);
    }

    public function test_create_staff_with_blank_email_is_stored_as_null(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/employees', $this->payload([
            'email' => '',
        ]));

        // Laravel turns empty strings into null, so a blank email is treated as no email.
        $response->assertStatus(201);
        $this->assertDatabaseHas('employees', ['name' => 'No Contact Staff', 'email' => null]);
    }

    public function test_create_staff_with_invalid_email_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/employees', $this->payload([
            'email' => 'not-an-email',
        ]));

        $response->assertStatus(422);
    }

    public function test_create_staff_with_duplicate_email_is_rejected(): void
    {
        $existing = Employee::factory()->create([
            'role_id' => $this->role->id,
            'role' => $this->role->name,
            'branch_id' => $this->branch->id,
            'email' => 'taken@example.com',
        ]);

        $response = $this->actingAs($this->admin)->postJson('/api/employees', $this->payload([
            'email' => $existing->email,
        ]));

        $response->assertStatus(422);
    }
}
