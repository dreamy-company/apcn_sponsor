<?php

namespace App\Livewire\Doctors;

use App\Actions\Doctor\CreateDoctorAction;
use App\Actions\Doctor\UpdateDoctorAction;
use App\DTOs\Doctor\DoctorData;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Support\ContactInfo;
use Illuminate\View\View;
use Livewire\Component;
use Mary\Traits\Toast;

class DoctorForm extends Component
{
    use Toast;

    public ?User $doctor = null;

    public string $name = '';

    public string $phone = '';

    public function mount(?User $doctor = null): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        if ($doctor && ! $doctor->isDoctor()) {
            abort(404);
        }

        $this->doctor = $doctor;

        if ($doctor) {
            $this->name = $doctor->name;
            $this->phone = $doctor->phone ?? '';
        }
    }

    public function save(): void
    {
        $validated = $this->validate();

        $data = new DoctorData(
            name: $validated['name'],
            phone: $validated['phone'] !== '' ? ContactInfo::normalizePhone($validated['phone']) : null,
        );

        $this->doctor
            ? app(UpdateDoctorAction::class)->execute($this->doctor, $data)
            : app(CreateDoctorAction::class)->execute($data);

        $this->success(
            $this->doctor ? __('Doctor updated.') : __('Doctor created.'),
            redirectTo: route('doctors.index'),
        );
    }

    public function render(): View
    {
        return view('livewire.doctors.doctor-form');
    }

    /**
     * @return array<string, list<string|PhoneNumber>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', new PhoneNumber],
        ];
    }
}
