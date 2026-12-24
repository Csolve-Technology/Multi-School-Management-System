<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Scopes\StatusAcademicSchoolScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;
use Modules\OnlineExam\Entities\InfixStudentTakeOnlineExam;

class SmOnlineExam extends Model
{
    use HasFactory;

    /** Unambiguous alphabet (no 0/O, 1/I/L) for classroom exam codes. */
    public const EXAM_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected static function boot(){
        parent::boot();
        static::addGlobalScope(new StatusAcademicSchoolScope);
    }

    /**
     * Cryptographically secure 6-character exam code, unique per school.
     */
    public static function generateUniqueExamCode(?int $schoolId = null): string
    {
        $schoolId = $schoolId ?: (Auth::check() ? (int) Auth::user()->school_id : 1);
        $alphabet = self::EXAM_CODE_ALPHABET;
        $max = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }

            $exists = static::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('exam_code', $code)
                ->exists();

            if (!$exists) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique exam code.');
    }

    public function assignExamCode(bool $force = false): string
    {
        if (!$force && !empty($this->exam_code)) {
            return $this->exam_code;
        }

        $this->exam_code = static::generateUniqueExamCode($this->school_id);
        $this->save();

        return $this->exam_code;
    }

    public function codeMatches(string $input): bool
    {
        if (empty($this->exam_code)) {
            return false;
        }

        return hash_equals(
            strtoupper($this->exam_code),
            strtoupper(trim($input))
        );
    }


    public function studentInfo()
    {
        return $this->belongsTo('App\SmStudent', 'id', 'student_id');
    }

    public function class()
    {
        return $this->belongsTo('App\SmClass', 'class_id', 'id');
    }

    public function section()
    {
        if (moduleStatusCheck('University')) {
            return $this->belongsTo('App\SmSection', 'un_section_id', 'id');
        } else {
            return $this->belongsTo('App\SmSection', 'section_id', 'id');
        }


    }

    public function examSections()
    {
        return $this->belongsToMany(SmSection::class, 'sm_online_exam_sections', 'online_exam_id', 'section_id')->withTimestamps();
    }

    public function sectionIds(): array
    {
        $ids = [];
        if ($this->examSectionsTableExists()) {
            $sections = $this->relationLoaded('examSections')
                ? $this->examSections
                : $this->examSections()->get(['sm_sections.id']);
            $ids = $sections->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        if ($this->section_id) {
            $ids[] = (int) $this->section_id;
        }
        return array_values(array_unique($ids));
    }

    public function sectionNames(): string
    {
        $names = [];
        if ($this->examSectionsTableExists()) {
            $sections = $this->relationLoaded('examSections')
                ? $this->examSections
                : $this->examSections()->orderBy('sm_sections.section_name')->get(['sm_sections.id', 'section_name']);
            $names = $sections->sortBy('section_name')->pluck('section_name')->filter()->values()->all();
        }
        if ($names === [] && $this->section) {
            $names[] = $this->section->section_name;
        }
        return implode(', ', $names);
    }

    public function syncSections(array $sectionIds): void
    {
        $sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
        if ($sectionIds === []) {
            return;
        }
        $this->section_id = $sectionIds[0];
        $this->save();
        if ($this->examSectionsTableExists()) {
            $this->examSections()->sync($sectionIds);
            $this->unsetRelation('examSections');
        }
    }

    public static function examSectionsTableExists(): bool
    {
        static $exists = null;
        if ($exists === null) {
            $exists = \Illuminate\Support\Facades\Schema::hasTable('sm_online_exam_sections');
        }
        return $exists;
    }

    public function scopeForSections($query, array $sectionIds)
    {
        $sectionIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
        if ($sectionIds === []) {
            return $query->whereRaw('1 = 0');
        }
        $table = $query->getModel()->getTable();
        return $query->where(function ($inner) use ($sectionIds, $table) {
            $inner->whereIn($table . '.section_id', $sectionIds);
            if (static::examSectionsTableExists()) {
                $inner->orWhereHas('examSections', function ($section) use ($sectionIds) {
                    $section->whereIn('sm_online_exam_sections.section_id', $sectionIds);
                });
            }
        });
    }

    public function scopeLatestFirst($query)
    {
        return $query->orderByDesc($query->getModel()->getTable() . '.id');
    }

    public function subject()
    {
        if (moduleStatusCheck('University')) {
            return $this->belongsTo('Modules\University\Entities\UnSubject', 'un_subject_id', 'id');
        } else {
            return $this->belongsTo('App\SmSubject', 'subject_id', 'id');
        }
    }

    public function unSemesterLabel()
    {
        return $this->belongsTo('Modules\University\Entities\UnSemesterLabel', 'un_semester_label_id', 'id')->withDefault();
    }

    public function assignQuestions()
    {
        return $this->hasMany('App\SmOnlineExamQuestionAssign', 'online_exam_id', 'id')->orderByDesc('id');
    }

    public function questionAssignments()
    {
        return $this->hasMany('App\SmOnlineExamQuestionAssign', 'online_exam_id', 'id');
    }

    public static function obtainedMarks($exam_id, $student_id, $record_id = null)
    {

        try {
            if (moduleStatusCheck('OnlineExam')==true) {
                $marks = InfixStudentTakeOnlineExam::select('status', 'student_done', 'total_marks')
                    ->where('online_exam_id', $exam_id)->where('student_id', $student_id)
                    ->where('student_record_id', $record_id)
                    ->first();
            } else {
                $marks = SmStudentTakeOnlineExam::select('status', 'total_marks')
                    ->where('online_exam_id', $exam_id)
                    ->where('student_id', $student_id)
                    ->first();
            }
            return $marks;
        } catch (\Exception $e) {
            $data = [];
            return $data;
        }
    }

    public function studentAttend()
    {
        return $this->hasOne('App\SmStudentTakeOnlineExam', 'online_exam_id', 'id');
    }

    public function smStudentTakeOnlineExam()
    {
        return $this->hasMany('App\SmStudentTakeOnlineExam', 'online_exam_id', 'id');
    }

    public function questionCount(): int
    {
        return (int) $this->assignQuestions()->count();
    }

    public function examSummary(): array
    {
        $className = optional($this->class)->class_name;
        $sectionName = optional($this->section)->section_name;
        $subjectName = optional($this->subject)->subject_name;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'class_section' => trim(($className ?: '') . (($this->sectionNames() ?: $sectionName) ? ' (' . ($this->sectionNames() ?: $sectionName) . ')' : '')),
            'subject' => $subjectName,
            'date' => $this->date ? dateConvert($this->date) : '',
            'time' => trim(
                ($this->start_time ? date('h:i A', strtotime($this->start_time)) : '')
                . (($this->start_time || $this->end_time) ? ' - ' : '')
                . ($this->end_time ? date('h:i A', strtotime($this->end_time)) : '')
            ),
            'percentage' => $this->percentage,
            'question_count' => $this->questionCount(),
            'exam_code' => $this->exam_code,
            'status' => (int) $this->status,
        ];
    }

}
