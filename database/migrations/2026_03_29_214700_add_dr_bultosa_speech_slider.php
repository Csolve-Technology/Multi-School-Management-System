<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('speech_sliders')) {
            return;
        }

        $image = 'public/uploads/theme/edulia/speech_slider/speech-2.jpg';
        $name = 'Dr. Bultosa';
        $designation = 'Oromia Region Education Office Head';
        $speech = 'Quality education is the pathway to regional prosperity. As Head of the Oromia Region Education Office, I am committed to strengthening schools, supporting teachers, and working closely with city and zonal education offices so every learner can thrive.';

        // Add to every school that already has featured leadership messages
        $schoolIds = DB::table('speech_sliders')
            ->where('layout', 'featured')
            ->where('is_active', 1)
            ->distinct()
            ->pluck('school_id');

        if ($schoolIds->isEmpty()) {
            $schoolIds = collect([1]);
        }

        foreach ($schoolIds as $schoolId) {
            $exists = DB::table('speech_sliders')
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($name, $designation) {
                    $q->where('name', 'like', '%Bultosa%')
                        ->orWhere('designation', $designation);
                })
                ->exists();

            if ($exists) {
                continue;
            }

            // Place after Regional President (order 2): bump zone leaders
            DB::table('speech_sliders')
                ->where('school_id', $schoolId)
                ->where('layout', 'featured')
                ->where('display_order', '>=', 3)
                ->where('is_active', 1)
                ->increment('display_order');

            DB::table('speech_sliders')->insert([
                'name' => $name,
                'designation' => $designation,
                'speech' => $speech,
                'image' => $image,
                'layout' => 'featured',
                'display_order' => 3,
                'is_active' => 1,
                'school_id' => $schoolId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('speech_sliders')) {
            return;
        }

        DB::table('speech_sliders')
            ->where('name', 'like', '%Bultosa%')
            ->where('designation', 'Oromia Region Education Office Head')
            ->delete();
    }
};
