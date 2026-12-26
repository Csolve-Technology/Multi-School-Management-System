<?php

namespace App\Http\Requests\Admin\Examination;

use Illuminate\Foundation\Http\FormRequest;

class MeritListReportRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [];

        if (moduleStatusCheck('University')) {
            $rules += [
                'un_session_id' => 'required',
                'un_faculty_id' => 'nullable',
                'un_department_id' => 'required',
                'un_academic_id' => 'required',
                'un_semester_id' => 'required',
                'un_semester_label_id' => 'required',
                'exam_type' => 'required',
                // 'student_id' => 'required',
            ];
        } else {
            $rules +=[
                'exams' => 'required|array|min:1',
                'exams.*' => 'integer',
                'class' => 'required',
                'section' => 'required',
            ];
        }
        return $rules;
    }

    protected function prepareForValidation()
    {
        if (!$this->filled('exams') && $this->filled('exam')) {
            $this->merge(['exams' => [$this->exam]]);
        }
    }

    public function messages()
    {
        return [
            'exams.required' => __('reports.roster_select_exam'),
            'exams.min' => __('reports.roster_select_exam'),
        ];
    }

    public function attributes()
    {
        $rules = [];

        if (moduleStatusCheck('University')) {
            $rules += [
                'un_session_id' => "session",
                'un_faculty_id' => "faculty",
                'un_department_id' => "department",
                'un_academic_id' => "academic",
                'un_semester_id' => "semester",
                'un_semester_label_id' => "semester label",
                'student_id' => "student",
            ];
        }
        return $rules;
    }
}
