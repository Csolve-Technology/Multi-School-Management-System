<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Speech slider content is managed in Frontend CMS (admin Speech Slider).
     *
     * This migration previously seeded a "Dr. Bultosa" row and queried columns
     * (layout, is_active, display_order) that are only added later by
     * 2026_11_28_004300_add_layout_fields_to_speech_sliders_table — which
     * broke production DBs that still had the older speech_sliders schema.
     *
     * Kept as a no-op so already-deployed environments can finish migrate
     * without inserting/overwriting CMS-managed production speech content.
     */
    public function up(): void
    {
        // Intentionally empty — manage speeches via Frontend CMS.
    }

    public function down(): void
    {
        // Intentionally empty.
    }
};
