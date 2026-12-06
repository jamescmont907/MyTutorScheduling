<?php
/**
 * Tutor Index Page
 *
 * @author    Nik Shovkomud
 * @copyright 2026 
 * @version   1.0
 */
  /* Quick Paths */
  /* note the 2 after __FILE__, because it's 3 directories deep */
  include_once (realpath(dirname(__FILE__, 3).'/php/session.php'));
  /* Check Role */
  include_once (ROOT_PATH . '/php/check_tutor.php');


  header("location: " . BASE_URL . "/mockups/tutor_dashboard.php");
  exit();
