<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_owner;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'import_file' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:51200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'import_file.required' => 'Chọn tệp CSV hoặc XLSX để xem trước.',
            'import_file.file' => 'Tệp tải lên không hợp lệ.',
            'import_file.extensions' => 'Chỉ hỗ trợ tệp định dạng .csv, .txt hoặc .xlsx.',
            'import_file.max' => 'Dung lượng tệp tối đa là 50 MB.',
        ];
    }
}
