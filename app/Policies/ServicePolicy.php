<?php
namespace App\Policies;
use App\Models\Service; use App\Models\User;
class ServicePolicy{
 public function viewAny(User $u):bool{return in_array($u->type,['super_admin','tenant_admin','service_provider','customer'],true);}
 public function view(User $u,Service $s):bool{return $u->type==='super_admin'||$u->tenant_id===$s->tenant_id;}
 public function create(User $u):bool{return in_array($u->type,['super_admin','tenant_admin','service_provider'],true);}
 public function update(User $u,Service $s):bool{return $u->type==='super_admin'||($u->type==='tenant_admin'&&$u->tenant_id===$s->tenant_id)||($u->type==='service_provider'&&$s->provider_id===$u->id);}
 public function delete(User $u,Service $s):bool{return $this->update($u,$s);}
}
