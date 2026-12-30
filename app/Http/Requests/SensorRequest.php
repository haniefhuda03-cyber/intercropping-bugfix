<?php

namespace App\Http\Requests;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

class SensorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'page' => ['sometimes', 'integer', 'between:1,10000000'],
            'date' => ['required_with:start_time,end_time', 'nullable', 'date_format:Y-m-d'],
            'start_time' => ['required_with:end_time', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_with:start_time', 'nullable', 'date_format:H:i', 'after_or_equal:start_time'],
        ];
    }

    protected function passedValidation(): void
    {
        // A tab left open across account changes must not reuse another session's readings.
        if ($this->hasHeader('X-Monitor-Context')) {
            $context = $this->session()->get('monitor.context.'.$this->user()->getKey());
            abort_unless($context && $this->header('X-Monitor-Context') === $context, 403);
        }

        $device = Device::find($this->integer('device_id'), ['id']);
        abort_unless($device && $this->user()->can('view', $device), 403);
    }
}
