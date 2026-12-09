<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->withCount('orders')
            ->search($request->query('q'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $customer = Customer::create($request->validate($this->rules(), $this->messages()));

        if ($request->expectsJson()) {
            return response()->json($customer->only(['id', 'name', 'phone', 'address']), 201);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Customer added.');
    }

    public function show(Customer $customer): View
    {
        $orders = $customer->orders()->withCount('items')->latest()->paginate(10);

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => $customer->orders()->where('status', '!=', 'cancelled')->sum('total_amount'),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validate($this->rules($customer), $this->messages()));

        return redirect()->route('customers.show', $customer)->with('success', 'Customer changes saved.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted. Their past orders are kept.');
    }

    private function rules(?Customer $customer = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/',
                Rule::unique('customers', 'phone')->whereNull('deleted_at')->ignore($customer?->id),
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number, like 0917 123 4567.',
            'phone.unique' => 'A customer with this phone number already exists.',
        ];
    }
}
