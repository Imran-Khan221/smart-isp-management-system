<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();

            $table->date('date_of_birth')->nullable()->after('name');
            $table->string('gender', 30)->nullable()->after('date_of_birth');
            $table->string('office_phone', 30)->nullable()->after('phone');
            $table->string('guardian_phone', 30)->nullable()->after('office_phone');
            $table->string('marital_status', 30)->nullable()->after('guardian_phone');
            $table->string('facebook_link')->nullable()->after('email');
            $table->string('reference', 150)->nullable()->after('facebook_link');
            $table->string('district', 80)->nullable()->after('reference');
            $table->string('upazila', 80)->nullable()->after('district');
            $table->text('working_experience')->nullable()->after('upazila');
            $table->text('present_address')->nullable()->after('address');
            $table->text('permanent_address')->nullable()->after('present_address');

            $table->string('attendance_device', 80)->nullable()->after('permanent_address');
            $table->string('punch_card_id', 80)->nullable()->after('attendance_device');
            $table->string('in_time', 20)->nullable()->after('punch_card_id');
            $table->string('out_time', 20)->nullable()->after('in_time');

            $table->string('last_degree', 120)->nullable()->after('out_time');
            $table->string('institution_board', 150)->nullable()->after('last_degree');
            $table->string('passing_year', 20)->nullable()->after('institution_board');
            $table->string('image_path')->nullable()->after('passing_year');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'date_of_birth',
                'gender',
                'office_phone',
                'guardian_phone',
                'marital_status',
                'facebook_link',
                'reference',
                'district',
                'upazila',
                'working_experience',
                'present_address',
                'permanent_address',
                'attendance_device',
                'punch_card_id',
                'in_time',
                'out_time',
                'last_degree',
                'institution_board',
                'passing_year',
                'image_path',
            ]);
        });
    }
};
