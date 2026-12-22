<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class SecurityTenantTest extends TestCase
{
    use RefreshDatabase;
    protected function tearDown(): void { TenantContext::clear(); parent::tearDown(); }
    private function tenant(string $slug): Tenant { return Tenant::create(['name'=>$slug,'slug'=>$slug,'domain'=>$slug.'.test','is_active'=>true]); }
    private function user(?Tenant $t,string $type,string $email): User { return User::create(['fname'=>'A','lname'=>'B','email'=>$email,'password'=>Hash::make('password123'),'type'=>$type,'tenant_id'=>$t?->id]); }
    public function test_protected_route_requires_token(): void { $this->getJson('/api/categories')->assertUnauthorized(); }
    public function test_tenant_scope_fails_closed_and_isolates(): void {
        $a=$this->tenant('a'); $b=$this->tenant('b');
        TenantContext::set($a,true); Category::create(['tenant_id'=>$a->id,'name'=>'A']); Category::create(['tenant_id'=>$b->id,'name'=>'B']);
        TenantContext::clear(); $this->assertSame(0, Category::count());
        $admin=$this->user($a,'tenant_admin','admin@a.test');
        $this->actingAs($admin,'sanctum')->getJson('/api/categories')->assertOk()->assertJsonFragment(['name'=>'A'])->assertJsonMissing(['name'=>'B']);
    }
    public function test_public_cannot_register_tenant_admin_and_tenant_admin_cannot_escalate(): void {
        $a=$this->tenant('a'); $admin=$this->user($a,'tenant_admin','admin@a.test');
        $this->postJson('/api/tenants/register-admin',['fname'=>'X','lname'=>'Y','email'=>'x@test','password'=>'password123','password_confirmation'=>'password123','tenant_id'=>$a->id])->assertUnauthorized();
        $this->actingAs($admin,'sanctum')->postJson('/api/admin-users',['fname'=>'X','lname'=>'Y','email'=>'x2@test','password'=>'password123','password_confirmation'=>'password123','type'=>'super_admin'])->assertForbidden();
        $this->assertDatabaseMissing('users',['email'=>'x2@test']);
    }
    public function test_customer_registration_requires_tenant(): void {
        $this->postJson('/api/auth/register/customer',['fname'=>'X','lname'=>'Y','email'=>'c@test','password'=>'password123','password_confirmation'=>'password123'])->assertUnprocessable();
    }
}
