<?php
namespace App\Policies;
use App\Models\CommissionRate; use App\Models\User;
class CommissionRatePolicy{
 public function viewAny(User $u):bool{return in_array($u->type,['super_admin','tenant_admin'],true);}
 public function view(User $u,CommissionRate $r):bool{return $u->type==='super_admin'||($u->type==='tenant_admin'&&$u->tenant_id===$r->tenant_id);}
 public function create(User $u):bool{return in_array($u->type,['super_admin','tenant_admin'],true);}
 public function update(User $u,CommissionRate $r):bool{return $this->view($u,$r);}
 public function delete(User $u,CommissionRate $r):bool{return $this->view($u,$r);}
}
