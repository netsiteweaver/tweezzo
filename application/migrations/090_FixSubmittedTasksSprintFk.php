<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * submitted_tasks.sprint_id had a foreign key to `sprints.001`, a table that no longer exists
 * (left over from an old rename). MySQL then refuses every insert with a sprint, so developers and
 * customers could not submit tasks. Point the key at `sprints` instead.
 */
class Migration_FixSubmittedTasksSprintFk extends CI_Migration {

    public function up()
    {
        $fks = $this->db->query("
            SELECT kcu.CONSTRAINT_NAME AS name, kcu.REFERENCED_TABLE_NAME AS ref_table
            FROM information_schema.KEY_COLUMN_USAGE kcu
            WHERE kcu.TABLE_SCHEMA = DATABASE()
              AND kcu.TABLE_NAME = 'submitted_tasks'
              AND kcu.COLUMN_NAME = 'sprint_id'
              AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
        ")->result();

        $hasGood = false;
        foreach ($fks as $fk) {
            if ($fk->ref_table === 'sprints') {
                $hasGood = true;
                continue;
            }
            $this->db->query("ALTER TABLE `submitted_tasks` DROP FOREIGN KEY `" . str_replace('`', '', $fk->name) . "`");
        }
        if ($hasGood) {
            return;
        }

        // Rows pointing at sprints that no longer exist would block the new key
        $this->db->query("
            UPDATE submitted_tasks st
            LEFT JOIN sprints s ON s.id = st.sprint_id
            SET st.sprint_id = NULL
            WHERE st.sprint_id IS NOT NULL AND s.id IS NULL
        ");

        $this->db->query("
            ALTER TABLE `submitted_tasks`
            ADD CONSTRAINT `fk_st_sprint` FOREIGN KEY (`sprint_id`) REFERENCES `sprints` (`id`)
        ");
    }

    public function down()
    {
        // Not restoring a key to a table that does not exist.
    }
}
