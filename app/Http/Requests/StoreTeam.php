<?php

namespace App\Http\Requests;

class StoreTeam extends CoreRequest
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
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/^(?=.*\p{Lu})(?=.*\p{Nd})(?=.*[\p{P}\p{S}])/su'],
            'image' => 'image|max:2048',
            'mobile' => 'required|numeric',
            'calling_code' => 'required_with:mobile'
        ];
    }

    public function messages(): array
    {
        return [
            'password.min' => __('messages.teamPasswordRequirements'),
            'password.regex' => __('messages.teamPasswordRequirements'),
        ];
    }
}
