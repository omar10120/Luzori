<?php

namespace App\Http\Requests\CenterUser;

use Illuminate\Foundation\Http\FormRequest;

class ReportSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'staff_show_price_percentage' => 'nullable|boolean',
            'staff_price_percentage'      => 'nullable|numeric|min:0|max:100',
            'staff_show_total_tips'       => 'nullable|boolean',
            'staff_show_tips_percentage'  => 'nullable|boolean',
            'staff_tips_percentage'       => 'nullable|numeric|min:0|max:100',
            'tips_show_total' => 'nullable|boolean',
            'tips_show_percentage' => 'nullable|boolean',
            'tips_percentage' => 'nullable|numeric|min:0|max:100',
        ];
    }
}