<?php

namespace App\Http\Requests\Admin;

use App\Rules\GlobalEmailUnique;
use Illuminate\Foundation\Http\FormRequest;

class CenterRequest extends FormRequest
{
    /**
     * Determine if the admin is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('support_chat_enabled')) {
            $this->merge(['support_chat_enabled' => $this->boolean('support_chat_enabled')]);
        }
        if ($this->has('support_tickets_enabled')) {
            $this->merge(['support_tickets_enabled' => $this->boolean('support_tickets_enabled')]);
        }
        if ($this->has('trusted_devices_enabled')) {
            $this->merge(['trusted_devices_enabled' => $this->boolean('trusted_devices_enabled')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        if (isset($this->id)) {
            return [
                'id' => 'required|exists:centers,id',
                'name' => 'required',
                'domain' => 'required|string|unique:centers,domain,' . $this->id,
                'business_type' => 'required|in:salon,cafe,restaurant,retail',
                'email' => ['required', 'email', new GlobalEmailUnique($this->id, 'centers')],
                'country_code' => 'required|string',
                'phone' => 'required|numeric|digits_between:6,10|unique:centers,phone,' . $this->id,
                'currency' => 'nullable|string|max:10',
                'password' => 'nullable|min:6|max:15|same:password_confirmation',
                'password_confirmation' => 'nullable|min:6|max:15',
                'role' => 'required',
                'image' => 'nullable|image|max:4096|mimes:jpg,jpeg,png,gif|mimetypes:image/jpeg,image/png',
                'primary_image' => 'nullable|array|max:4',
                'primary_image.*' => 'image|max:4096|mimes:jpg,jpeg,png,gif|mimetypes:image/jpeg,image/png',
                'delete_primary_images' => 'nullable|string',
                'status' => 'nullable|in:pending,approve,reject',
                'support_chat_enabled' => 'nullable|boolean',
                'support_tickets_enabled' => 'nullable|boolean',
                'reject_reason' => 'nullable|string',
                'rate' => 'nullable|in:recently_viewed,recommended,new_to,trending',
                'bank_name' => 'nullable|string|max:40',
                'expire_date' => 'nullable|date',
                'admin_discount' => 'nullable|numeric|min:0|max:100',
                'iban' => 'nullable|string',
                'BankAccountHolderName' => 'nullable|string',
                'BusinessName' => 'nullable|string',
                'BankAccount' => 'nullable|string',
                'BankId' => 'nullable|string',
                'center_device_limit' => 'nullable|integer|min:0|max:1000',
                'trusted_devices_enabled' => 'nullable|boolean',
            ];
        } else {
            return [
                'name' => 'required',
                'domain' => 'required|string|unique:centers',
                'business_type' => 'required|in:salon,cafe,restaurant,retail',
                'email' => ['required', 'email', new GlobalEmailUnique()],
                'country_code' => 'required|string',
                'phone' => 'required|numeric|digits_between:6,10|unique:centers',
                'currency' => 'nullable|string|max:10',
                'password' => 'required|min:6|max:15|same:password_confirmation',
                'role' => 'required',
                'image' => 'nullable|image|max:4096|mimes:jpg,jpeg,png,gif|mimetypes:image/jpeg,image/png',
                'primary_image' => 'nullable|array|max:4',
                'primary_image.*' => 'image|max:4096|mimes:jpg,jpeg,png,gif|mimetypes:image/jpeg,image/png',
                'delete_primary_images' => 'nullable|string',
                'status' => 'nullable|in:pending,approve,reject',
                'support_chat_enabled' => 'nullable|boolean',
                'support_tickets_enabled' => 'nullable|boolean',
                'expire_date' => 'nullable|date',
                'reject_reason' => 'nullable|string',
                'rate' => 'nullable|in:recently_viewed,recommended,new_to,trending',
                'bank_name' => 'nullable|string|max:40',
                'admin_discount' => 'nullable|numeric|min:0|max:100',
                'iban' => 'nullable|string',
                'BankAccountHolderName' => 'nullable|string',
                'BusinessName' => 'nullable|string',
                'BankAccount' => 'nullable|string',

                'BankId' => 'nullable|string',
            ];
        }
    }
}
