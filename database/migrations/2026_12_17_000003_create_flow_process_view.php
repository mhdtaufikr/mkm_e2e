<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateFlowProcessView extends Migration
{
    public function up()
    {
        // Do not replace a working view on an existing installation.
        $connection = DB::connection($this->getConnection());
        if ($connection->getDriverName() === 'sqlite') {
            $exists = $connection->selectOne("SELECT name FROM sqlite_master WHERE name = 'flow_process_view'");
        } else {
            $exists = $connection->selectOne(
                'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$connection->getDatabaseName(), 'flow_process_view']
            );
        }
        if ($exists) {
            return;
        }

        // Same joins, latest-date snapshots and column aliases as the existing dashboard view.
        // No root@localhost DEFINER: the view uses the deployment connection's permissions.
        $connection->unprepared(<<<'SQL'
CREATE VIEW `flow_process_view` AS
SELECT
    boms.raw_material AS `Raw Material (L301)`,
    l301.beg AS `Beg Stock (L301)`,
    l301.rcv AS `Received (L301)`,
    l301.supply AS `Supply (L301)`,
    l301.sto AS `Stock (L301)`,
    boms.raw_material AS `Raw Material (L302)`,
    l302.beg AS `Beg Stock (L302)`,
    l302.rcv AS `Received (L302)`,
    l302.supply AS `Supply (L302)`,
    l302.sto AS `Stock (L302)`,
    boms.after_press AS `After Press Material (L305)`,
    l305.beg AS `Beg Stock (L305)`,
    l305.rcv AS `Received (L305)`,
    l305.supply AS `Supply (L305)`,
    l305.sto AS `Stock (L305)`,
    boms.after_press AS `After Press Material (L310)`,
    l310.beg AS `Beg Stock (L310)`,
    l310.rcv AS `Received (L310)`,
    l310.supply AS `Supply (L310)`,
    l310.sto AS `Stock (L310)`,
    boms.finish_good AS `Finish Good (L306)`,
    l306.beg AS `Beg Stock (L306)`,
    l306.rcv AS `Received (L306)`,
    NULL AS `Supply (L306)`,
    l306.sto AS `Stock (L306)`
FROM mst_boms boms
LEFT JOIN (SELECT * FROM l301_s WHERE date = (SELECT MAX(date) FROM l301_s)) l301
    ON boms.raw_material = l301.material_name
LEFT JOIN (SELECT * FROM l302_s WHERE date = (SELECT MAX(date) FROM l302_s)) l302
    ON boms.raw_material = l302.material_name
LEFT JOIN (SELECT * FROM l305_s WHERE date = (SELECT MAX(date) FROM l305_s)) l305
    ON boms.after_press = l305.material_name
LEFT JOIN (SELECT * FROM l310_s WHERE date = (SELECT MAX(date) FROM l310_s)) l310
    ON boms.after_press = l310.material_name
LEFT JOIN (SELECT * FROM l306_s WHERE date = (SELECT MAX(date) FROM l306_s)) l306
    ON boms.finish_good = l306.material_name
SQL
        );
    }

    public function down()
    {
        // Preserve the dashboard view on rollback, including any pre-existing definition.
    }
}
