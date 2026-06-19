<?php

namespace App\Http\Controllers;

use App\Services\CreditLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    public function store(Request $request, CreditLedger $ledger): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $ledger->topUp((int) $validated['quantity'], 'Manual credit top up');

        return back()->with('status', "{$validated['quantity']} credits added.");
    }
}
