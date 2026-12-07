<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;
use App\Support\Enums\Gender;
use Illuminate\Validation\Rule;

class SaveMagangSuratMasukRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $letterMimes = implode(',', (array) config('diklat.magang.letter_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('diklat.uploads.max_kb', 2048);
        $hasExistingFile = (bool) $this->input('has_existing_file');

        return [
            'letter_number' => ['required', 'string', 'max:150'],
            'letter_date' => ['required', 'date', 'before_or_equal:today'],
            'received_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:letter_date'],
            'campus_id' => ['required', 'uuid', 'exists:campuses,id'],
            'subject' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'has_existing_file' => ['boolean'],
            'letter_file' => [$hasExistingFile ? 'nullable' : 'required', 'file', 'mimes:'.$letterMimes, 'max:'.$maxKb],

            'participants' => ['required', 'array', 'min:1'],
            'participants.*.id' => ['nullable', 'uuid'],
            'participants.*.full_name' => ['required', 'string', 'max:255'],
            'participants.*.nim' => ['nullable', 'string', 'max:50'],
            'participants.*.birth_place' => ['nullable', 'string', 'max:100'],
            'participants.*.birth_date' => ['nullable', 'date', 'before:today'],
            'participants.*.gender' => ['required', Rule::enum(Gender::class)],
            'participants.*.address' => ['nullable', 'string', 'max:1000'],
            'participants.*.phone' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^\+?[0-9][0-9\-\s]{6,}$/'],
            'participants.*.email' => ['nullable', 'email', 'max:255'],
            'participants.*.education_level_id' => ['required', 'uuid', 'exists:education_levels,id'],
            'participants.*.study_program_id' => ['required', 'uuid', 'exists:study_programs,id'],
            'participants.*.major_id' => ['nullable', 'uuid', 'exists:majors,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'letter_date.before_or_equal' => 'Tanggal surat tidak boleh melebihi hari ini.',
            'received_date.before_or_equal' => 'Tanggal diterima tidak boleh melebihi hari ini.',
            'received_date.after_or_equal' => 'Tanggal diterima tidak boleh sebelum tanggal surat.',
            'participants.*.birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'max' => ':attribute maksimal :max karakter.',
            'letter_file.max' => 'Ukuran file surat masuk maksimal :max KB.',
            'letter_file.mimes' => 'Format file surat masuk harus: :values.',
            'letter_file.file' => 'File surat masuk tidak valid.',
            'letter_file.required' => 'File surat masuk wajib diunggah.',
            'uuid' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'participants.required' => 'Tambahkan minimal satu peserta magang.',
            'participants.min' => 'Tambahkan minimal satu peserta magang.',
            'participants.*.phone.regex' => 'Nomor HP tidak valid. Gunakan angka, contoh 081234567890.',
            'participants.*.phone.min' => 'Nomor HP minimal :min digit.',
            'participants.*.phone.max' => 'Nomor HP maksimal :max karakter.',
            'participants.*.gender.enum' => 'Jenis kelamin tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'letter_number' => 'Nomor surat',
            'letter_date' => 'Tanggal surat',
            'received_date' => 'Tanggal diterima',
            'campus_id' => 'Institusi/Kampus',
            'subject' => 'Perihal',
            'notes' => 'Catatan',
            'letter_file' => 'File surat masuk',
            'participants' => 'Peserta',
            'participants.*.full_name' => 'Nama lengkap',
            'participants.*.nim' => 'NIM',
            'participants.*.birth_place' => 'Tempat lahir',
            'participants.*.birth_date' => 'Tanggal lahir',
            'participants.*.gender' => 'Jenis kelamin',
            'participants.*.address' => 'Alamat',
            'participants.*.phone' => 'Nomor HP',
            'participants.*.email' => 'Email',
            'participants.*.education_level_id' => 'Jenjang pendidikan',
            'participants.*.study_program_id' => 'Program studi',
            'participants.*.major_id' => 'Jurusan',
        ];
    }
}
