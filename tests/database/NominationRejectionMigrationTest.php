<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class NominationRejectionMigrationTest extends CIUnitTestCase
{
    public function testExistingNominationsAreNotRejectedAfterMigration(): void
    {
        require_once APPPATH . 'Database/Migrations/2026-12-01-120000_AddNominationRejection.php';

        $db = Database::connect('tests', false);
        $forge = Database::forge($db);
        $forge->addField(['id' => ['type' => 'INT']]);
        $forge->createTable('nominations');
        $db->table('nominations')->insert(['id' => 1]);

        $migration = new App\Database\Migrations\AddNominationRejection($forge);
        $migration->up();

        $row = $db->table('nominations')->select('rejected')->where('id', 1)->get()->getRowArray();
        $this->assertSame(0, (int) $row['rejected']);

        $db->table('nominations')->where('id', 1)->update(['rejected' => true]);
        $row = $db->table('nominations')->select('rejected')->where('id', 1)->get()->getRowArray();
        $this->assertSame(1, (int) $row['rejected']);

        $db->close();
    }
}
