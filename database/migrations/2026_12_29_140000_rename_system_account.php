<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Rename the seeded system account and its base on databases created before the rename.
     */
    public function up(): void
    {
        $this->rename('Legor', 'High Command', 'Arakis', 'Headquarters');
    }

    public function down(): void
    {
        $this->rename('High Command', 'Legor', 'Headquarters', 'Arakis');
    }

    private function rename(string $oldUser, string $newUser, string $oldBase, string $newBase): void
    {
        $userId = DB::table('users')->where('username', $oldUser)->value('id');
        if ($userId === null) {
            return;
        }

        DB::table('users')->where('id', $userId)->update(['username' => $newUser]);
        DB::table('planets')->where('user_id', $userId)->where('name', $oldBase)->update(['name' => $newBase]);
    }
};
