<?php
namespace App\Policies;
use App\Models\Category; use App\Models\User;
class CategoryPolicy{
 public function viewAny(User $u):bool{return in_array($u->type,['super_admin','tenant_admin','service_provider','customer'],true);}
 public function view(User $u,Category $c):bool{return $u->type==='super_admin'||$u->tenant_id===$c->tenant_id;}
 public function create(User $u):bool{return in_array($u->type,['super_admin','tenant_admin'],true);}
 public function update(User $u,Category $c):bool{return $u->type==='super_admin'||($u->type==='tenant_admin'&&$u->tenant_id===$c->tenant_id);}
 public function delete(User $u,Category $c):bool{return $this->update($u,$c);}
}
