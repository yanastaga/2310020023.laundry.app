<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_cannot_open_another_branch_order_url_after_login(): void
    {
        $cashier = $this->cashierFor($this->branch('BJM', 'Cabang Balikpapan'));
        $samarinda = $this->branch('SMD', 'Cabang Samarinda');

        $this->post(route('login'), [
            'email' => $cashier->email,
            'password' => 'password',
        ])->assertRedirectToRoute('dashboard');

        $this->get(route('branches.orders.show', ['branch' => $samarinda->code, 'order' => 1]))
            ->assertForbidden();
    }

    public function test_cashier_sees_only_the_assigned_branch_on_the_dashboard(): void
    {
        $balikpapan = $this->branch('BJM', 'Cabang Balikpapan');
        $this->branch('SMD', 'Cabang Samarinda');
        $cashier = $this->cashierFor($balikpapan);

        $this->actingAs($cashier)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Cabang Balikpapan')
            ->assertDontSeeText('Cabang Samarinda')
            ->assertSessionHas('active_branch_id', $balikpapan->id);
    }

    public function test_cashier_cannot_switch_to_an_unassigned_branch(): void
    {
        $balikpapan = $this->branch('BJM', 'Cabang Balikpapan');
        $samarinda = $this->branch('SMD', 'Cabang Samarinda');
        $cashier = $this->cashierFor($balikpapan);

        $this->actingAs($cashier)->post(route('branch.switch'), ['branch_id' => $samarinda->id])
            ->assertForbidden()
            ->assertSessionHas('active_branch_id', $balikpapan->id);
    }

    public function test_owner_can_switch_to_another_active_branch(): void
    {
        $this->branch('BJM', 'Cabang Balikpapan');
        $samarinda = $this->branch('SMD', 'Cabang Samarinda');
        $owner = User::factory()->for(Role::create(['name' => 'owner']))->create();

        $this->actingAs($owner)->post(route('branch.switch'), ['branch_id' => $samarinda->id])
            ->assertRedirectToRoute('dashboard')
            ->assertSessionHas('active_branch_id', $samarinda->id);
    }

    public function test_cashier_reaches_the_order_route_for_the_assigned_branch(): void
    {
        $balikpapan = $this->branch('BJM', 'Cabang Balikpapan');
        $cashier = $this->cashierFor($balikpapan);

        $this->actingAs($cashier)
            ->get(route('branches.orders.show', ['branch' => $balikpapan->code, 'order' => 1]))
            ->assertNotFound();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function branch(string $code, string $name): Branch
    {
        return Branch::create(['code' => $code, 'name' => $name]);
    }

    private function cashierFor(Branch $branch): User
    {
        $cashier = User::factory()->for(Role::create(['name' => 'kasir']))->create();
        $cashier->branches()->attach($branch, ['is_default' => true]);

        return $cashier;
    }
}
