<?php

use yii\db\Migration;

/**
 * ECTVS: users — firstname/lastname, and align roles (super_admin -> it_admin)
 */
class m260427_000002_ectvs_009_user_names_and_roles extends Migration
{
    public function safeUp()
    {
        // Add columns (PostgreSQL)
        $this->addColumn('"user"', 'firstname', $this->string(128));
        $this->addColumn('"user"', 'lastname', $this->string(128));

        // Align roles
        $this->update('"user"', ['role' => 'it_admin'], ['role' => 'super_admin']);
    }

    public function safeDown()
    {
        echo "m260427_000002_ectvs_009_user_names_and_roles cannot be reverted automatically.\n";
        return false;
    }
}

