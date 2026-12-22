<?php
namespace App\Policies;
use App\Models\User; use App\Models\Vat;
class VatPolicy{
 public function viewAny(User $u):bool{return in_array($u->type,['super_admin','tenant_admin'],true);}
 public function view(User $u,Vat $v):bool{return $u->type==='super_admin'||($u->type==='tenant_admin'&&$u->tenant_id===$v->tenant_id);}
 public function create(User $u):bool{return in_array($u->type,['super_admin','tenant_admin'],true);}
 public function update(User $u,Vat $v):bool{return $this->view($u,$v);}
 public function delete(User $u,Vat $v):bool{return $this->view($u,$v);}
}
