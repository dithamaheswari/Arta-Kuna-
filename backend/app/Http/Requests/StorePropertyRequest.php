<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            
            // Mengikuti isi enum di database
            'category' => 'required|in:art,craft,textile,jewelry,antique,instrument,ceremony,other',
            
            // Opsional atau default, berikan batasan string yang wajar
            'condition' => 'nullable|string|max:255', 
            
            // Decimal(10,2) maksimal nilainya adalah 99999999.99
            'weight' => 'nullable|numeric|min:0|max:99999999', 
            'dimensions' => 'nullable|string|max:255',
            
            // Informasi lokasi baru
            'origin' => 'nullable|string|max:255',
            'pickup_address' => 'nullable|string',
            
            // Keuangan dan lelang (Decimal 15,2)
            'starting_price' => 'required|numeric|min:0|max:9999999999999',
            'bid_increment' => 'required|numeric|min:1|max:9999999999999',
            'buy_now_price' => 'nullable|numeric|gt:starting_price|max:9999999999999',
            
            // Waktu lelang
            'start_at' => 'required|date|after_or_equal:today',
            'end_at' => 'required|date|after:start_at',
            
            // Validasi media gambar pendukung
            'images' => 'required|array|min:1',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:4096'
        ];
    }
}