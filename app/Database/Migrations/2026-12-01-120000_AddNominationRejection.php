<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNominationRejection extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('nominations', [
            'rejected' => ['type' => 'BOOLEAN', 'default' => false],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('nominations', 'rejected');
    }
}
