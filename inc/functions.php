<?php
    // Allows autoversioning of css and js files

    /**
     *  Given a file, i.e. /css/base.css, appends the file's mtime as a query
     *  string, i.e. /css/base.css?v=1221534296, so browsers fetch the file again
     *  after it changes. A query string needs no server rewrite rules.
     *
     *  @param $file  The file to be loaded.  Must be an absolute path (i.e.
     *                starting with slash).
     */
    function auto_version($file)
    {
      if(strpos($file, '/') !== 0 || !file_exists($_SERVER['DOCUMENT_ROOT'] . $file))
      return $file;

      return $file . '?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . $file);
    }

    /**
     *  Renders the site-wide notice bar from a settings file (see inc/notice.php).
     *  Prints nothing when there is no message or it is outside its dates.
     *
     *  @param $file  Absolute path of the settings file.
     *  @param $now   Optional DateTimeImmutable, for testing.
     */
    function render_notice($file, $now = null)
    {
      if (!is_file($file)) return;
      $notice = require $file;
      if (!is_array($notice)) return;

      $message = trim($notice['message'] ?? '');
      if ($message === '') return;

      $tz  = new DateTimeZone('Europe/Amsterdam');
      $now = $now ?: new DateTimeImmutable('now', $tz);

      $from  = notice_date($notice['from']  ?? '', $tz, false);
      $until = notice_date($notice['until'] ?? '', $tz, true);
      if ($from  && $now < $from)  return;
      if ($until && $now > $until) return;

      $type = (($notice['type'] ?? 'info') === 'belangrijk') ? 'belangrijk' : 'info';
      $id   = substr(md5($message), 0, 8);   // a changed message is shown again after being closed

      echo '<div class="notice-bar notice-' . $type . '" role="status" data-notice-id="' . $id . '">'
         . '<p>' . $message . '</p></div>'
         // hide it straight away if the visitor already closed it (js/notice.js adds the close button)
         . '<script>try{if(sessionStorage.getItem("notice-' . $id . '"))document.currentScript.previousElementSibling.hidden=true}catch(e){}</script>';
    }

    /**
     *  Reads a 'YYYY-MM-DD' or 'YYYY-MM-DD HH:MM' string. A date without a time
     *  means the start of that day, or the end of it when $endOfDay is true.
     *  Returns null for an empty or unreadable value.
     */
    function notice_date($text, $tz, $endOfDay)
    {
      $text = trim((string) $text);
      if ($text === '') return null;
      try {
        $date = new DateTimeImmutable($text, $tz);
      } catch (Exception $e) {
        return null;
      }
      if ($endOfDay && preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
        $date = $date->setTime(23, 59, 59);
      }
      return $date;
    }
?>
