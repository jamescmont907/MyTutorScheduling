<?php
/**
 * Guest Index Page
 *
 * @author    Joshua Connor <connorj4@southernct.edu>
 * @copyright 2026 
 * @date      2026-02-24
 * @version   1.0
 */
  /* Quick Paths */
  /* note the 2 after __FILE__, because it's 3 directories deep */
  include_once (realpath(dirname(__FILE__, 3).'/php/session.php'));
  /* Check Role */
  include_once (ROOT_SRC_PATH .'/check_guest.php');


  header("location: " . BASE_URL . "/mockups/tutor_dashboard.php");
  exit();
