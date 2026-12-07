<?php
/**
 * Setup for every page in dashboards/student/
 *
 * One include gives a page: the logged-in user ($user_id, $user_role, ...),
 * 
 *
 *   include_once (realpath(dirname(__FILE__, 3).'/php/student_page.php'));
 */

include_once (realpath(dirname(__FILE__).'/session.php'));   // login check + $user_id + $db_connection
include_once (ROOT_SRC_PATH . '/check_student.php');         // only role 2 (user) may continue
include_once (ROOT_SRC_PATH . '/helper_functions.php');     // query helpers

/* Where the user pages live, for links and redirects */
DEFINE('USER_URL', BASE_URL . '/dashboards/student');
