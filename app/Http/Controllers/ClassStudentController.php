<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Rules\GhanaPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassStudentController extends Controller
{
    public function index(Request $request, SchoolClass $class): Response
    {
        $this->authorizeClass($request, $class);

        return Inertia::render('attendance/students', [
            'class' => ['id' => $class->id, 'name' => $class->name],
            'students' => $class->students()
                ->orderBy('name')
                ->get(['id', 'name', 'admission_no', 'guardian_name', 'guardian_phone', 'date_of_birth', 'gender']),
        ]);
    }

    public function store(Request $request, SchoolClass $class): RedirectResponse
    {
        $this->authorizeClass($request, $class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'admission_no' => ['required', 'string', 'max:50', 'unique:students,admission_no'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30', new GhanaPhone],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
        ]);

        Student::create([
            'school_class_id' => $class->id,
            'name' => $data['name'],
            'admission_no' => $data['admission_no'],
            'guardian_name' => $data['guardian_name'] ?? null,
            'guardian_phone' => GhanaPhone::normalize($data['guardian_phone'] ?? null),
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
        ]);

        return back();
    }

    public function update(Request $request, SchoolClass $class, Student $student): RedirectResponse
    {
        $this->authorizeClass($request, $class);

        abort_unless($student->school_class_id === $class->id, 403, 'This student is not in your class.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'admission_no' => ['required', 'string', 'max:50', Rule::unique('students', 'admission_no')->ignore($student->id)],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30', new GhanaPhone],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
        ]);

        $student->update([
            'name' => $data['name'],
            'admission_no' => $data['admission_no'],
            'guardian_name' => $data['guardian_name'] ?? null,
            'guardian_phone' => GhanaPhone::normalize($data['guardian_phone'] ?? null),
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
        ]);

        return back();
    }

    protected function authorizeClass(Request $request, SchoolClass $class): void
    {
        $teacher = $request->user()->teacher;

        abort_unless(
            $teacher && $class->homeroom_teacher_id === $teacher->id,
            403,
            'You are not the homeroom teacher for this class.'
        );
    }
}