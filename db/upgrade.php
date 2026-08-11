<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @package    enrol_apply
 * @copyright  emeneo.com (http://emeneo.com/)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Johannes Burk <johannes.burk@sudile.com>
 */

defined('MOODLE_INTERNAL') || die;

function xmldb_enrol_apply_upgrade($oldversion) {
    global $CFG, $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2016012801) {

        // Define table enrol_apply_applicationinfo to be created.
        $table = new xmldb_table('enrol_apply_applicationinfo');

        // Adding fields to table enrol_apply_applicationinfo.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userenrolmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('comment', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table enrol_apply_applicationinfo.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));
        $table->add_key('userenrolment', XMLDB_KEY_FOREIGN_UNIQUE, array('userenrolmentid'), 'user_enrolments', array('id'));

        // Conditionally launch create table for enrol_apply_applicationinfo.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Apply savepoint reached.
        upgrade_plugin_savepoint(true, 2016012801, 'enrol', 'apply');
    }

    if ($oldversion < 2016042202) {
        // Invert settings for showing standard and extra user profile fields.
        $enrolapply = enrol_get_plugin('apply');
        $showstandarduserprofile = $enrolapply->get_config('show_standard_user_profile') == 0 ? true : false;
        $enrolapply->set_config('show_standard_user_profile', $showstandarduserprofile);
        $showextrauserprofile = $enrolapply->get_config('show_extra_user_profile') == 0 ? true : false;
        $enrolapply->set_config('show_extra_user_profile', $showextrauserprofile);

        $instances = $DB->get_records('enrol', array('enrol' => 'apply'));
        foreach ($instances as $instance) {
            $instance->customint1 = !$instance->customint1;
            $instance->customint2 = !$instance->customint2;
            $DB->update_record('enrol', $instance, true);
        }
    }

    if ($oldversion < 2016060803) {
        // Convert old notification settings.
        $enrolapply = enrol_get_plugin('apply');

        $sendmailtoteacher = $enrolapply->get_config('sendmailtoteacher');
        $notifycoursebased = $sendmailtoteacher;
        $enrolapply->set_config('notifycoursebased', $notifycoursebased);
        $enrolapply->set_config('sendmailtoteacher', null);

        $sendmailtomanager = $enrolapply->get_config('sendmailtomanager');
        $notifyglobal = $sendmailtomanager ? '$@ALL@$' : '';
        $enrolapply->set_config('notifyglobal', $notifyglobal);
        $enrolapply->set_config('sendmailtomanager', null);

        $instances = $DB->get_records('enrol', array('enrol' => 'apply'));
        foreach ($instances as $instance) {
            $sendmailtoteacher = $instance->customint3;
            $notify = $sendmailtoteacher ? '$@ALL@$' : '';
            $instance->customtext3 = $notify;
            $instance->customint3 = null;
            $instance->customint4 = null;
            $DB->update_record('enrol', $instance, true);
        }
    }

    if ($oldversion < 2017032400) {
        $enrolapply = enrol_get_plugin('apply');

        $instances = $DB->get_records('enrol', array('enrol' => 'apply'));
        foreach ($instances as $instance) {
            $instance->customint3 = 0;
            $DB->update_record('enrol', $instance, true);
        }
    }

    if ($oldversion < 2018112603) {
        $instances = $DB->get_records('enrol', array('enrol' => 'apply'));
        foreach ($instances as $instance) {
            $instance->customint6 = 1;
            $DB->update_record('enrol', $instance, true);
        }
    }

    if ($oldversion < 2021120501) {

        // Define table
        $table = new xmldb_table('enrol_apply_groups');

        // Adding fields
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null, null);
        $table->add_field('enrolid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'id');
        $table->add_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'id');

        // Adding keys
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('enrol', XMLDB_KEY_FOREIGN, ['enrolid'], 'enrol', ['id']);
        $table->add_key('group', XMLDB_KEY_FOREIGN, ['groupid'], 'groups', ['id']);

        // Create table if not exist
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Apply savepoint reached.
        upgrade_plugin_savepoint(true, 2021120501, 'enrol', 'apply');
    }

    if ($oldversion < 2021120607) {
        $day = 86400;
        $DB->set_field('enrol',
            'expirythreshold',
            $day,
            array('enrol' => 'apply')
        );
    }

    if ($oldversion < 2023060101) {
        $table = new xmldb_table('enrol_apply_applicationinfo');
        $field = new xmldb_field('group', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'comment'); 
        $key = new xmldb_key('group', XMLDB_KEY_FOREIGN, ['group'], 'groups', ['id']);

        // Conditionally launch add field group.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $dbman->add_key($table, $key);
        }
        upgrade_plugin_savepoint(true, 2023060101, 'enrol', 'apply');
    }

    if ($oldversion < 2023060501) {

        // Rename field group on table enrol_apply_applicationinfo to NEWNAMEGOESHERE.
        $table = new xmldb_table('enrol_apply_applicationinfo');
        $field = new xmldb_field('group', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'comment');

        // Launch rename field group.
        $dbman->rename_field($table, $field, 'selected_group');

        // Apply savepoint reached.
        upgrade_plugin_savepoint(true, 2023060501, 'enrol', 'apply');
    }

    if ($oldversion < 2026081100) {
        $table = new xmldb_table('enrol_apply_applicationinfo');

        // Drop invalid foreign key on selected group (0 means no group selected).
        $key = new xmldb_key('group', XMLDB_KEY_FOREIGN, ['group'], 'groups', ['id']);
        if ($dbman->find_key_name($table, $key)) {
            $dbman->drop_key($table, $key);
        }
        $key = new xmldb_key('group', XMLDB_KEY_FOREIGN, ['selected_group'], 'groups', ['id']);
        if ($dbman->find_key_name($table, $key)) {
            $dbman->drop_key($table, $key);
        }

        // Backfill and enforce default for sites that added the column without one.
        if ($dbman->field_exists($table, new xmldb_field('selected_group'))) {
            $DB->set_field_select('enrol_apply_applicationinfo', 'selected_group', 0, 'selected_group IS NULL');
            $field = new xmldb_field('selected_group', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'comment');
            $dbman->change_field_default($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026081100, 'enrol', 'apply');
    }

    return true;
}
