<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductWait;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "Me avisa quando chegar": quem está esperando um produto voltar ao estoque. */
class ProductWaitController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->merge(['phone' => only_digits($request->input('phone')) ?: null]);
        $data = $request->validate([
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('company_id', tenant_id())],
            'name' => ['nullable', 'required_without:customer_id', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'min:10', 'max:13'],
            'note' => ['nullable', 'string', 'max:200'],
        ], ['name.required_without' => 'Escolha o cliente ou escreva o nome.', 'phone.min' => 'WhatsApp incompleto: use DDD + número.'], ['phone' => 'WhatsApp']);

        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $duplicate = ProductWait::where('product_id', $product->id)->waiting()
            ->when($customer, fn ($q) => $q->where('customer_id', $customer->id), fn ($q) => $q->where('name', trim($data['name'])))->exists();
        if ($duplicate) {
            return back()->with('error', ($customer?->name ?? trim($data['name'])).' já está na lista de espera deste produto.');
        }

        ProductWait::create([
            'product_id' => $product->id,
            'customer_id' => $customer?->id,
            'name' => $customer?->name ?? trim($data['name']),
            'phone' => $customer ? null : ($data['phone'] ?? null),
            'note' => $data['note'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return redirect(route('products.show', $product).'#espera')->with('success', 'Anotado. Quando o produto chegar, ele aparece em "Hoje na sua loja" para você avisar.');
    }

    /** Abre o WhatsApp avisando que chegou e marca como avisado. */
    public function notify(ProductWait $wait, WhatsAppService $whatsapp): RedirectResponse
    {
        $wait->load('product', 'customer');
        $phone = $whatsapp->normalizePhone($wait->phone());
        if (! $phone) {
            return back()->with('error', $wait->name.' não tem WhatsApp cadastrado.');
        }

        $first = str($wait->name)->explode(' ')->first();
        $message = "Olá, {$first}! Chegou o {$wait->product->fullName()} que você pediu aqui na ".tenant()->company()->name
            .' ('.money($wait->product->sale_price).'). Quer que eu separe para você?';
        $wait->update(['notified_at' => now()]);

        return redirect()->away($whatsapp->link($phone, $message));
    }

    public function destroy(ProductWait $wait): RedirectResponse
    {
        $product = $wait->product;
        $wait->delete();

        return redirect(route('products.show', $product).'#espera')->with('success', 'Removido da lista de espera.');
    }
}
