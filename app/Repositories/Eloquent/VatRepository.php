<?php

namespace App\Repositories\Eloquent;
use App\Models\Vat;
use App\Repositories\Contracts\VatRepositoryInterface;

class VatRepository implements VatRepositoryInterface
{
    public function all()
    {
        return Vat::all();
    }

    public function find($id)
    {
        return Vat::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['tenant_id'] = auth()->user()->tenant_id;
        return Vat::create($data);
    }

    public function update($id, array $data)
    {
        $vat = $this->find($id);
        $vat->update($data);
        return $vat;
    }

    public function delete($id)
    {
        $vat = $this->find($id);
        return $vat->delete();
    }
}
