<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            
            // Sinkronisasi dengan kategori ENUM database baru
            'category' => 'sometimes|required|in:art,craft,textile,jewelry,antique,instrument,ceremony,other',
            
            // Kolom spesifikasi fisik baru
            'condition' => 'nullable|string|max:255',
            'weight' => 'nullable|numeric|min:0|max:99999999',
            'dimensions' => 'nullable|string|max:255',
            
            // Alamat logistik barang
            'origin' => 'nullable|string|max:255',
            'pickup_address' => 'nullable|string',
            
            // Aturan keuangan lelang (Decimal 15,2)
            'starting_price' => 'sometimes|required|numeric|min:0|max:9999999999999',
            'bid_increment' => 'sometimes|required|numeric|min:1|max:9999999999999',
            
            // Validasi buy_now_price secara dinamis
            'buy_now_price' => [
                'nullable',
                'numeric',
                'max:9999999999999',
                function ($attribute, $value, $fail) {
                    // Cek jika ada starting_price di request atau gunakan dari data yang sudah di-input sebelumnya
                    $startingPrice = $this->input('starting_price') ?? $this->route('property')?->starting_price;
                    if ($startingPrice && $value <= $startingPrice) {
                        $fail('Harga beli langsung (buy now) harus lebih besar dari harga awal lelang.');
                    }
                },
            ],
            
            // Penjadwalan waktu lelang
            'start_at' => 'sometimes|required|date',
            'end_at' => 'sometimes|required|date|after:start_at',
            
            // Gambar bersifat nullable saat update jika user tidak ingin mengganti gambar lama
            'images' => 'nullable|array',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:4096'
        ];
    }
}