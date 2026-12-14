<?php

namespace App\Http\Requests\Admin\StudentInfo;

use App\GlobalVariable;
use App\User;
use App\SmStudent;
use App\Traits\CustomFields;
use App\Models\StudentRecord;
use Illuminate\Validation\Rule;
use App\Models\SmStudentRegistrationField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SmStudentAdmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    use CustomFields;
    public function authorize()
    {
        return true;
    }

    /**
     * Prefill guardian fields from mother/father when empty so edit/save
     * is not blocked for students who only have parent data filled.
     */
    protected function prepareForValidation(): void
    {
        $pick = static function (...$candidates) {
            foreach ($candidates as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    return trim((string) $value);
                }
            }
            return null;
        };

        $merge = [];
        $guardianName = $pick($this->guardians_name, $this->mothers_name, $this->fathers_name);
        $guardianPhone = $pick($this->guardians_phone, $this->mothers_phone, $this->fathers_phone);
        $guardianOccupation = $pick($this->guardians_occupation, $this->mothers_occupation, $this->fathers_occupation);
        $guardianAddress = $pick($this->guardians_address, $this->current_address, $this->permanent_address);

        if (!$this->filled('guardians_name') && $guardianName !== null) {
            $merge['guardians_name'] = $guardianName;
        }
        if (!$this->filled('guardians_phone') && $guardianPhone !== null) {
            $merge['guardians_phone'] = $guardianPhone;
        }
        if (!$this->filled('guardians_occupation') && $guardianOccupation !== null) {
            $merge['guardians_occupation'] = $guardianOccupation;
        }
        if (!$this->filled('guardians_address') && $guardianAddress !== null) {
            $merge['guardians_address'] = $guardianAddress;
        }

        if (!$this->filled('relationButton') && !$this->filled('relation')) {
            if ($this->filled('mothers_name') || $this->filled('mothers_phone')) {
                $merge['relationButton'] = 'M';
                $merge['relation'] = 'Mother';
            } elseif ($this->filled('fathers_name') || $this->filled('fathers_phone')) {
                $merge['relationButton'] = 'F';
                $merge['relation'] = 'Father';
            } elseif (!empty($merge['guardians_name']) || $this->filled('guardians_name')) {
                $merge['relationButton'] = 'O';
                $merge['relation'] = 'Other';
            }
        } elseif ($this->filled('relationButton') && !$this->filled('relation')) {
            $map = ['F' => 'Father', 'M' => 'Mother', 'O' => 'Other'];
            $code = (string) $this->input('relationButton');
            if (isset($map[$code])) {
                $merge['relation'] = $map[$code];
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * Guardian/parent fields are required only when creating a new parent
     * (not linking an existing one) and only for new admissions.
     * Student edit must remain saveable even when historical guardian data is empty.
     */
    private function guardianFieldsRequired(array $field, string $fieldName): bool
    {
        if ($this->filled('parent_id') || $this->filled('staff_parent')) {
            return false;
        }
        // Editing an existing student: do not hard-block on guardian completeness.
        if ($this->filled('id')) {
            return false;
        }
        return in_array($fieldName, $field, true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(Request $request)
    {
        $maxFileSize =generalSetting()->file_size*1024;
        $student = null;
        $class_ids = [$this->class];
        $section_ids = [$this->section];
   
        if ($this->id) {
            $student = SmStudent::with('parents', 'studentRecords', 'user')->findOrFail($this->id);
            $class_ids = $student->studentRecords->pluck('class_id')->toArray();
            $section_ids = $student->studentRecords->pluck('section_id')->toArray();
        }


        $school_id = auth()->user()->school_id;
        $academic_id = getAcademicId();


        $field = SmStudentRegistrationField::where('school_id', $school_id)
            ->when(in_array(auth()->user()->role_id, [10, 2]), function ($query) {
                $query->where('student_edit', 1)->where('is_required', 1);
            })
            ->when(auth()->user()->role_id == 3, function ($query) {
                $query->where('parent_edit', 1)->where('is_required', 1);
            })
            ->when(!in_array(auth()->user()->role_id, [2,3,GlobalVariable::isAlumni()]), function ($query) {
                $query->where('is_required', 1);
            })
            ->pluck('field_name')
            ->toArray();
        $user_role_id = null;
        if ($this->filled('phone_number') || $this->filled('email_address')) {
            $user = User::when($this->filled('phone_number') && !$this->email_address, function ($q) {
                $q->where('phone_number', $this->phone_number)->orWhere('username', $this->phone_number);
            })
            ->when($this->filled('email_address') && !$this->phone_number, function ($q) {
                $q->where('email', $this->email_address)->orWhere('username', $this->email_address);
            })
            ->when($this->filled('email_address') && $this->filled('phone_number'), function ($q) {
                $q->where('phone_number', $this->phone_number);
            })
            ->first();
            if ($user) {
                $user_role_id = ($user->role_id == 2 || $user->role_id == GlobalVariable::isAlumni()) ? $user->role_id : null;
            } 
        }

        $rules= [

            'admission_number' => ['integer', Rule::unique('sm_students', 'admission_no')->ignore(optional($student)->id)->where('school_id', $school_id), Rule::requiredIf(function () use ($field) {
                return in_array('admission_number', $field);
            })],
            
            'first_name' => ['max:100', Rule::requiredIf(function () use ($field) {
                return in_array('first_name', $field);
            })],
            'last_name' => [Rule::requiredIf(function () use ($field) {
                return in_array('last_name', $field);
            }),'max:100'],

            'gender' => [Rule::requiredIf(function () use ($field) {
                return in_array('gender', $field);
            })],
            'date_of_birth' => ['before:'. date('Y-m-d'),'after:1900-01-01', Rule::requiredIf(function () use ($field) {
                return in_array('date_of_birth', $field);
            })],
            'blood_group'=>[Rule::requiredIf(function () use ($field) {
                return in_array('blood_group', $field);
            }),'nullable','integer'],
            'religion'=>[Rule::requiredIf(function () use ($field) {
                return in_array('religion', $field);
            }),'nullable','integer'],
            'caste'=>[Rule::requiredIf(function () use ($field) {
                return in_array('caste', $field);
            })],

            'admission_date'=>['before:tomorrow', Rule::requiredIf(function () use ($field) {
                return in_array('admission_date', $field);
            }),'date'],
            'student_category_id'=>[Rule::requiredIf(function () use ($field) {
                return in_array('student_category_id', $field);
            }),'nullable','integer'],
            'student_group_id' => [Rule::requiredIf(function () use ($field) {
                return in_array('student_group_id', $field);
            }),'nullable','integer'],
            'height'=>[Rule::requiredIf(function () use ($field) {
                return in_array('height', $field);
            })],
            'weight'=>[Rule::requiredIf(function () use ($field) {
                return in_array('weight', $field);
            })],
           
            'fathers_name'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'fathers_name');
            }),'nullable','max:100'],
            'fathers_occupation'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'fathers_occupation');
            }),'nullable','max:100'],
            'fathers_phone'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'fathers_phone');
            }),'nullable','max:100'],
            'mothers_name'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'mothers_name');
            }),'nullable','max:100'],
            'mothers_occupation'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'mothers_occupation');
            }),'nullable','max:100'],
            'mothers_phone'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'mothers_phone');
            }),'nullable','max:100'],
            'guardians_name' =>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'guardians_name');
            }),'nullable','max:100'],
            'relation'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'relation');
            }),'nullable'],
          
            'guardians_occupation'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'guardians_occupation');
            }), 'nullable', 'max:100'],
            'guardians_address' => [Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'guardians_address');
            }),'nullable','max:200'],
          
            'current_address' => [Rule::requiredIf(function () use ($field) {
                return in_array('current_address', $field);
            }),'max:200'],
            'permanent_address' => [Rule::requiredIf(function () use ($field) {
                return in_array('permanent_address', $field);
            }),'max:200'],
            'route'=>[Rule::requiredIf(function () use ($field) {
                return in_array('route', $field);
            }),'nullable','integer'],
            'vehicle' =>[Rule::requiredIf(function () use ($field) {
                return in_array('vehicle', $field);
            }),'nullable','integer'],
            'dormitory_name'=>[Rule::requiredIf(function () use ($field) {
                return in_array('dormitory_name', $field);
            }),'nullable','integer'],
            'room_number' =>[Rule::requiredIf(function () use ($field) {
                return in_array('room_number', $field);
            }),'nullable','integer'],
            'national_id_number'=>[Rule::requiredIf(function () use ($field) {
                return in_array('national_id_number', $field);
            })],
            'local_id_number'=>[Rule::requiredIf(function () use ($field) {
                return in_array('local_id_number', $field);
            })],
            'bank_account_number'=>[Rule::requiredIf(function () use ($field) {
                return in_array('bank_account_number', $field);
            })],
            'bank_name'=>[Rule::requiredIf(function () use ($field) {
                return in_array('bank_name', $field);
            })],
            'previous_school_details'=>[Rule::requiredIf(function () use ($field) {
                return in_array('previous_school_details', $field);
            })],
            'additional_notes'=>[Rule::requiredIf(function () use ($field) {
                return in_array('additional_notes', $field);
            })],
            'ifsc_code'=>[Rule::requiredIf(function () use ($field) {
                return in_array('ifsc_code', $field);
            })],
            'admission_type'=>[Rule::requiredIf(function () use ($field) {
                return in_array('admission_type', $field);
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.admission_types', [])))],
            'middle_name'=>[Rule::requiredIf(function () use ($field) {
                return in_array('middle_name', $field);
            }), 'nullable', 'max:100'],
            'disability'=>[Rule::requiredIf(function () use ($field) {
                return in_array('disability', $field);
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.disability_options', [])))],
            'disability_description'=>[
                Rule::requiredIf(function () use ($field) {
                    return ($this->disability === 'yes') && (in_array('disability_description', $field) || in_array('disability', $field));
                }),
                'nullable', 'max:500',
            ],
            'country_of_birth'=>[Rule::requiredIf(function () use ($field) {
                return in_array('country_of_birth', $field);
            }), 'nullable', 'max:100'],
            'region_of_birth'=>[Rule::requiredIf(function () use ($field) {
                return in_array('region_of_birth', $field);
            }), 'nullable', 'max:100'],
            'zone_of_birth'=>[Rule::requiredIf(function () use ($field) {
                return in_array('zone_of_birth', $field);
            }), 'nullable', 'max:100'],
            'woreda_of_birth'=>[Rule::requiredIf(function () use ($field) {
                return in_array('woreda_of_birth', $field);
            }), 'nullable', 'max:100'],
            'nationality'=>[Rule::requiredIf(function () use ($field) {
                return in_array('nationality', $field);
            }), 'nullable', 'max:100'],
            'region'=>[Rule::requiredIf(function () use ($field) {
                return in_array('region', $field);
            }), 'nullable', 'max:100'],
            'zone'=>[Rule::requiredIf(function () use ($field) {
                return in_array('zone', $field);
            }), 'nullable', 'max:100'],
            'woreda'=>[Rule::requiredIf(function () use ($field) {
                return in_array('woreda', $field);
            }), 'nullable', 'max:100'],
            'kebele'=>[Rule::requiredIf(function () use ($field) {
                return in_array('kebele', $field);
            }), 'nullable', 'max:100'],
            'area'=>[Rule::requiredIf(function () use ($field) {
                return in_array('area', $field);
            }), 'nullable', 'max:100'],
            'student_economic_status'=>[Rule::requiredIf(function () use ($field) {
                return in_array('student_economic_status', $field);
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.economic_status', [])))],
            'parent_status'=>[Rule::requiredIf(function () use ($field) {
                return in_array('parent_status', $field);
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.parent_status', [])))],
            'fathers_education_level'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'fathers_education_level');
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.education_levels', [])))],
            'mothers_education_level'=>[Rule::requiredIf(function () use ($field) {
                return $this->guardianFieldsRequired($field, 'mothers_education_level');
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.education_levels', [])))],
            'family_head_gender'=>[Rule::requiredIf(function () use ($field) {
                return !$this->parent_id && !$this->staff_parent && in_array('family_head_gender', $field);
            }), 'nullable', Rule::in(array_keys(config('student_ethiopia.family_head_gender', [])))],
            'document_file_1' => [
                Rule::requiredIf(function () use ($field) {
                    return in_array('document_file_1', $field);
                }),
                'nullable','max:' . $maxFileSize,],
            'document_file_2' => [
                Rule::requiredIf(function () use ($field) {
                    return in_array('document_file_2', $field);
                }),'nullable','max:' . $maxFileSize,],
            'document_file_3' => [
                Rule::requiredIf(function () use ($field) {
                    return in_array('document_file_3', $field);
                }),'nullable','max:' . $maxFileSize,
            ],
            'document_file_4' => [
                Rule::requiredIf(function () use ($field) {
                    return in_array('document_file_4', $field);
                }),'nullable','max:' . $maxFileSize,],
        ];

        if (moduleStatusCheck('Lead')==true) {
            $rules['lead_city'] = [Rule::requiredIf(function () use ($field) {
                return in_array('lead_city', $field);
            })];
            $rules['source_id'] =[Rule::requiredIf(function () use ($field) {
                return in_array('source_id', $field);
            })];
        }
        if (moduleStatusCheck('University') && !$this->id) {
            $rules += [
                'un_session_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('un_session_id', $field);
                })],
                'un_faculty_id' => [ 'sometimes', 'nullable', Rule::requiredIf(function () use ($field) {
                    return $this->filled('un_faculty_id') && in_array('un_faculty_id', $field);
                })],
                'un_department_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('un_department_id', $field);
                })],
                'un_academic_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('un_academic_id', $field);
                })],
                'un_semester_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('un_semester_id', $field);
                })],
                'un_semester_label_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('un_semester_label_id', $field);
                })],
                'un_section_id' => [Rule::requiredIf(function () use ($field) {
                    return  in_array('section', $field);
                })],
            ];
        } else {
            if ($request->has('session')) {
                $rules['session'] = [Rule::requiredIf(function () use ($field) {
                    return in_array('session', $field);
                })];
            }
            
            if ($request->has('class')) {
                $rules['class'] = [Rule::requiredIf(function () use ($field) {
                    return in_array('class', $field);
                })];
            }
            
            if ($request->has('section')) {
                $rules['section'] = [Rule::requiredIf(function () use ($field) {
                    return in_array('section', $field);
                })];
            }
        }

        if ($user_role_id !=2 || $user_role_id != GlobalVariable::isAlumni()) {
            $existingPhone = $student
                ? (string) ($student->mobile ?: optional($student->user)->phone_number)
                : null;
            $phoneUnchangedOnEdit = $student
                && $this->filled('phone_number')
                && (string) $this->phone_number === $existingPhone;

            $phoneRules = [
                'bail',
                Rule::requiredIf(function () use ($field) {
                    return in_array('phone_number', $field);
                }),
            ];

            // Keep own number on edit; uniqueness only for new admission or a changed number used by another student.
            if (!$phoneUnchangedOnEdit) {
                $phoneRules[] = Rule::unique('users', 'phone_number')
                    ->ignore(optional($student)->user_id)
                    ->where(function ($query) use ($student) {
                        $query->whereNotNull('phone_number')
                            ->where('phone_number', '!=', '')
                            ->whereExists(function ($sub) use ($student) {
                                $sub->selectRaw('1')
                                    ->from('sm_students')
                                    ->whereColumn('sm_students.user_id', 'users.id')
                                    ->when($student, function ($q) use ($student) {
                                        $q->where('sm_students.id', '!=', $student->id);
                                    });
                            });
                    });
            }

            $rules +=[
                'email_address' => ['bail',Rule::requiredIf(function () use ($field) {
                    return in_array('email_address', $field);
                }), 'sometimes','nullable','email', Rule::unique('users', 'email')->ignore(optional($student)->user_id)],
                'phone_number' => $phoneRules,
                'guardians_email' =>['bail', Rule::requiredIf(function () use ($field) {
                    return $this->guardianFieldsRequired($field, 'guardians_email');
                }), 'sometimes', 'nullable', 'email'],
                'guardians_phone'=>['bail', 'nullable', Rule::requiredIf(function () use ($field) {
                    return $this->guardianFieldsRequired($field, 'guardians_phone');
                }),'max:100', 'different:phone_number'],
                'roll_number' => ['sometimes', 'nullable', Rule::requiredIf(function () use ($field) {
                    return $this->filled('session') && in_array('roll_number', $field);
            }), Rule::unique('sm_students', 'roll_no')->ignore(optional($student)->id)->where('school_id', $school_id)->where('academic_id', $academic_id)->whereIn('class_id', $class_ids)->whereIn('section_id', $section_ids)],
            ];
        }
        
        if (is_show('custom_field') && isMenuAllowToShow('custom_field')){
            $rules += $this->generateValidateRules("student_registration");
        }

        $photoRule = ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:' . $maxFileSize];

        // Only validate uploaded files (never placeholder text inputs with the same field name).
        if ($this->hasFile('photo') || (!$this->id && in_array('photo', $field))) {
            $rules['photo'] = array_merge([
                Rule::requiredIf(function () use ($field) {
                    return !$this->id && in_array('photo', $field);
                }),
            ], $photoRule);
        }

        if ($this->hasFile('mothers_photo') || (!$this->id && !$this->parent_id && !$this->staff_parent && in_array('mothers_photo', $field))) {
            $rules['mothers_photo'] = array_merge([
                Rule::requiredIf(function () use ($field) {
                    return !$this->id && !$this->parent_id && !$this->staff_parent && in_array('mothers_photo', $field);
                }),
            ], $photoRule);
        }

        if ($this->hasFile('fathers_photo') || (!$this->id && !$this->parent_id && !$this->staff_parent && in_array('fathers_photo', $field))) {
            $rules['fathers_photo'] = array_merge([
                Rule::requiredIf(function () use ($field) {
                    return !$this->id && !$this->parent_id && !$this->staff_parent && in_array('fathers_photo', $field);
                }),
            ], $photoRule);
        }

        if ($this->hasFile('guardians_photo') || (!$this->id && !$this->parent_id && !$this->staff_parent && in_array('guardians_photo', $field))) {
            $rules['guardians_photo'] = array_merge([
                Rule::requiredIf(function () use ($field) {
                    return !$this->id && !$this->parent_id && !$this->staff_parent && in_array('guardians_photo', $field);
                }),
            ], $photoRule);
        }

        
        //added by abu nayem lead id number check replace of roll number
        return $rules;
    }
    public function attributes()
    {

        $attributes =  [
            'session' => 'Academic',
        ];
        if (moduleStatusCheck('Lead')==true) {
            $attributes['roll_number'] = 'ID Number';
            $attributes['source_id'] = 'Source';
            $attributes['lead_city'] = 'City';
        }

        if (moduleStatusCheck('University')) {
            $attributes['un_session_id'] = 'Session';
            $attributes['un_faculty_id'] = 'Faculty';
            $attributes['un_department_id'] = 'Department';
            $attributes['un_academic_id'] = 'Academic';
            $attributes['un_semester_id'] = 'Semester';
            $attributes['un_semester_label_id'] = 'Semester Label';
            $attributes['un_section_id'] = 'Section';
        }
        return $attributes;
    }
}
