<?php

namespace App\Livewire;

use App\Models\Item;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Payments extends Component
{
    public Item $item;

    public $profile;

    public string $selectPayment = '';

    public function getSelectPaymentLabelProperty(): string
    {
        return match ($this->selectPayment) {
            'konbini' => 'コンビニ払い',
            'card' => 'カード支払い',
            default => '未選択',
        };
    }

    public function mount(Item $item): void
    {
        $this->item = $item;
        $this->profile = Auth::user()->profile;
    }

    public function render()
    {
        return view('livewire.payments')
            ->layout('layouts.common');
    }
}
